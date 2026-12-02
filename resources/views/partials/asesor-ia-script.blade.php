{{--
    Lógica Alpine del Asesor IA (compartida por la burbuja y la página /asesor).
    Habla con el motor del sitio (app/Asesor) y con el polling de la bandeja.
--}}
<script>
    function asesorChat() {
        return {
            abierto: false,
            draft: '',
            pensando: false,
            enviando: false,
            pensandoTexto: 'Buscando en el catálogo…',
            seq: 0,
            modo: 'ia',
            ultimoId: 0,
            pollTimer: null,
            mensajes: [{
                key: 'hola', rol: 'asistente', id: 0,
                texto: '¡Hola! Soy el asistente de repuestos de Rejovot. Pasame el código de la pieza o decime qué repuesto buscás y para qué vehículo. Respondo con el catálogo; precio y stock te los confirma un vendedor.',
                productos: [], feedback: null, preguntarEsperada: false, esperada: '', hora: '',
            }],
            horaAhora() {
                return new Date().toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit', hour12: false });
            },
            scrollAbajo() {
                this.$nextTick(() => { const c = this.$refs.cuerpo; if (c) c.scrollTop = c.scrollHeight; });
            },
            abrir() {
                this.abierto = true;
                this.scrollAbajo();
                this.poll(); // sincroniza el modo y trae lo que llegó con el chat cerrado
            },
            arrancarPoll() {
                if (this.pollTimer) { return; }
                this.pollTimer = setInterval(() => this.poll(), 4000);
            },
            detenerPoll() {
                if (this.pollTimer) { clearInterval(this.pollTimer); this.pollTimer = null; }
            },
            mapMensaje(m) {
                return {
                    key: m.rol.charAt(0) + m.id, rol: m.rol,
                    id: m.rol === 'asistente' ? m.id : 0,
                    texto: m.texto, productos: m.productos || [], hora: m.hora || '',
                    feedback: null, preguntarEsperada: false, esperada: '',
                };
            },
            async poll() {
                if (!this.abierto) { this.detenerPoll(); return; }
                if (this.enviando) { return; } // no pisar el envío en curso con el polling (duplicaría el mensaje del cliente)
                try {
                    const res = await fetch('{{ route('asesor.mensajes') }}?after=' + this.ultimoId, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) { return; }
                    const d = await res.json();
                    this.modo = d.modo || 'ia';
                    let hubo = false;
                    for (const m of (d.mensajes || [])) {
                        if (m.id <= this.ultimoId) { continue; }
                        this.mensajes.push(this.mapMensaje(m));
                        this.ultimoId = m.id;
                        hubo = true;
                    }
                    if (hubo) { this.scrollAbajo(); }
                    if (this.modo !== 'ia') { this.arrancarPoll(); } else { this.detenerPoll(); }
                } catch (e) { /* un poll que falla no corta el chat */ }
            },
            async enviar(text) {
                const texto = (text ?? this.draft).trim();
                if (!texto || this.pensando || this.enviando) return;
                if (text === undefined) this.draft = '';
                this.mensajes.push({ key: 'c' + (++this.seq), rol: 'cliente', texto, hora: this.horaAhora() });
                this.pensando = (this.modo !== 'humano'); // "Buscando…" también en pendiente (la IA responde); solo con un vendedor (humano) no
                this.enviando = true;
                this.scrollAbajo();
                try {
                    const res = await fetch('{{ route('asesor.enviar') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        body: JSON.stringify({ cuerpo: texto }),
                    });
                    if (!res.ok) throw new Error();
                    const d = await res.json();
                    this.modo = d.modo || this.modo;
                    if (d.rol === 'asistente') {
                        this.mensajes.push({ key: 'a' + d.id, rol: 'asistente', id: d.id, texto: d.texto, productos: d.productos || [], hora: d.hora || '', feedback: null, preguntarEsperada: false, esperada: '' });
                        this.ultimoId = Math.max(this.ultimoId, d.id);
                    } else if (d.rol === 'sistema') {
                        this.mensajes.push({ key: 's' + d.id, rol: 'sistema', texto: d.texto, hora: d.hora || '' });
                        this.ultimoId = Math.max(this.ultimoId, d.id);
                    } else if (d.clienteId) {
                        this.ultimoId = Math.max(this.ultimoId, d.clienteId);
                    }
                    if (this.modo !== 'ia') this.arrancarPoll();
                } catch (e) {
                    this.mensajes.push({ key: 'e' + (++this.seq), rol: 'asistente', id: 0, texto: 'Uy, no pude responder en este momento. Probá de nuevo en un rato o escribinos por WhatsApp.', productos: [], hora: this.horaAhora(), feedback: null });
                } finally {
                    this.pensando = false;
                    this.enviando = false;
                    this.scrollAbajo();
                }
            },
            async enviarFoto(file) {
                if (!file || this.pensando || this.enviando) return;
                if (!file.type.startsWith('image/') || file.size > 8 * 1024 * 1024) {
                    this.mensajes.push({ key: 'e' + (++this.seq), rol: 'asistente', id: 0, texto: 'Mandame una foto (JPG, PNG o WEBP) de hasta 8 MB.', productos: [], hora: this.horaAhora(), feedback: null });
                    this.scrollAbajo(); this.$refs.file.value = ''; return;
                }
                const blob = URL.createObjectURL(file);
                const caption = this.draft.trim();
                this.draft = '';
                this.mensajes.push({ key: 'c' + (++this.seq), rol: 'cliente', texto: caption, imagen: blob, hora: this.horaAhora() });
                this.pensando = (this.modo !== 'humano'); // "Buscando…" también en pendiente (la IA responde); solo con un vendedor (humano) no
                this.pensandoTexto = 'Leyendo la foto…';
                this.enviando = true;
                this.scrollAbajo();
                const form = new FormData();
                form.append('foto', file);
                if (caption) form.append('caption', caption);
                try {
                    const res = await fetch('{{ route('asesor.foto') }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        body: form,
                    });
                    const d = await res.json().catch(() => ({}));
                    if (res.status === 429) throw new Error('Estás yendo muy rápido. Esperá unos segundos y probá de nuevo con la foto, o escribinos por WhatsApp.');
                    if (!res.ok) throw new Error(d.message || '');
                    this.modo = d.modo || this.modo;
                    if (d.id && d.texto) {
                        this.mensajes.push({ key: 'a' + d.id, rol: 'asistente', id: d.id, texto: d.texto, productos: d.productos || [], hora: d.hora || '', feedback: null, preguntarEsperada: false, esperada: '' });
                        this.ultimoId = Math.max(this.ultimoId, d.id);
                    } else if (d.clienteId) {
                        this.ultimoId = Math.max(this.ultimoId, d.clienteId);
                    }
                    if (this.modo !== 'ia') this.arrancarPoll();
                } catch (e) {
                    this.mensajes.push({ key: 'e' + (++this.seq), rol: 'asistente', id: 0, texto: (e.message || 'No pude procesar la foto ahora. Escribime el código de la pieza o qué repuesto buscás y te ayudo igual.'), productos: [], hora: this.horaAhora(), feedback: null });
                } finally {
                    this.pensando = false;
                    this.enviando = false;
                    this.pensandoTexto = 'Buscando en el catálogo…';
                    this.scrollAbajo();
                    this.$refs.file.value = '';
                }
            },
            votar(m, rating) {
                if (!m.id) return;
                if (rating === 'down') { m.preguntarEsperada = true; return; }
                this.enviarFeedback(m, 'up', '');
                m.feedback = 'up';
            },
            enviarDislike(m, conTexto) {
                this.enviarFeedback(m, 'down', conTexto ? (m.esperada || '') : '');
                m.preguntarEsperada = false;
                m.feedback = 'down';
            },
            async enviarFeedback(m, rating, esperada) {
                try {
                    await fetch('/asesor/mensaje/' + m.id + '/feedback', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        body: JSON.stringify({ rating, esperada }),
                    });
                } catch (e) { /* un feedback que falla no corta el chat */ }
            },
            async agregarCarrito(p) {
                if (!p || !p.codigo || p._agregando || p._agregado) return;
                p._error = false;
                p._agregando = true;
                try {
                    const res = await fetch('{{ route('asesor.carrito') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        body: JSON.stringify({ codigo: p.codigo }),
                    });
                    if (!res.ok) throw new Error();
                    const d = await res.json();
                    p._agregado = true;
                    // El contador del carrito en el header escucha este evento del window.
                    window.dispatchEvent(new CustomEvent('carrito-cantidad', { detail: { cantidad: d.cantidad } }));
                } catch (e) {
                    p._error = true;
                    setTimeout(() => { p._error = false; }, 2500);
                } finally {
                    p._agregando = false;
                }
            },
        };
    }
</script>
