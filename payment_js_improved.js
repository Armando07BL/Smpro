// Variables globales
let cursoActual = '';
let precioBase = 0;           // Precio original sin socio
let precioActual = 0;         // Precio que se muestra y se usa
let metodoPagoSeleccionado = '';
let nivelOfimatica = '';
let precioOfimatica = 0;
let socioComercialSeleccionado = ''; // Se obtiene del select

let sociosActivos = [];
let preciosPorSocio = {};
let stripeLinksSocios = {};
let preciosPorNivel = {};  // Precios de cursos por nivel: { "Ofimática con Copilot": { "Básico": 499, ... } }
let linksPorNivel = {};    // Links de Stripe por nivel
let cursosDisponibles = {}; // Cursos cargados desde la API con info de socios

// Variable para almacenar si se está usando un código válido
let usandoCodigoValido = false;
let datosCodigoValidado = null;
let siteConfig = null;

// ============================================================
// CARGAR CONFIGURACIÓN DEL SITIO (Masterclass y Calendario)
// ============================================================
function cargarConfiguracionSitio() {
    fetch('site_config.json')
        .then(response => response.json())
        .then(data => {
            siteConfig = data;
            
            // Actualizar masterclass
            if (data.masterClass) {
                actualizarMasterclassEnDOM(data.masterClass);
            }
            
            // Actualizar calendario
            if (data.calendarEvents) {
                actualizarCalendarioEnDOM(data.calendarEvents);
            }
        })
        .catch(error => console.error('Error cargando configuración del sitio:', error));
}

function actualizarMasterclassEnDOM(masterClass) {
    const titleElement = document.getElementById('masterClassTitle');
    if (titleElement) titleElement.textContent = masterClass.title;
    
    const dateElement = document.getElementById('masterClassDate');
    if (dateElement) dateElement.textContent = new Date(masterClass.date).toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' });
    
    const timeElement = document.getElementById('masterClassTime');
    if (timeElement) timeElement.textContent = masterClass.time + ' hrs';
    
    const descElement = document.getElementById('masterClassDescription');
    if (descElement) descElement.textContent = masterClass.description;
    
    const durationElement = document.getElementById('masterClassDuration');
    if (durationElement) durationElement.textContent = masterClass.duration;
    
    const modalidadElement = document.getElementById('masterClassModalidad');
    if (modalidadElement) modalidadElement.textContent = 'Modalidad: ' + masterClass.modalidad;
}

function actualizarCalendarioEnDOM(eventos) {
    const container = document.getElementById('eventosCalendario');
    if (!container) return;
    
    container.innerHTML = '';
    eventos.forEach(evento => {
        const eventDiv = document.createElement('div');
        eventDiv.className = 'calendar-event';
        eventDiv.innerHTML = `
            <div class="event-date">${new Date(evento.fecha).toLocaleDateString('es-ES', { day: 'numeric', month: 'short' })}</div>
            <div class="event-time">${evento.hora}</div>
            <div class="event-title">${evento.titulo}</div>
            <div class="event-modality">${evento.modalidad}</div>
        `;
        container.appendChild(eventDiv);
    });
}
    fetch('obtener_cursos.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Guardar referencia de cursos con info de socios
                cursosDisponibles = {
                    normales: data.cursos_normales,
                    porNivel: data.cursos_por_nivel
                };
                
                // Inicializar precios y links dinámicos
                sincronizarPagosDinamicos();

                // Procesar y mostrar cursos en el DOM
                renderizarCursosEnDOM();
            }
        })
        .catch(error => console.error('Error cargando cursos:', error));
}

function renderizarCursosEnDOM() {
    // Renderizar cursos normales
    const cursosNormalesContainer = document.querySelector('#cursosNormales .row');
    if (cursosNormalesContainer && cursosDisponibles.normales) {
        cursosNormalesContainer.innerHTML = '';
        cursosDisponibles.normales.forEach(curso => {
            const cursoHTML = document.createElement('div');
            cursoHTML.className = 'col-12 col-lg-6 p-2';
            cursoHTML.innerHTML = `
                <div class="card curso-card h-100 rounded-3 p-4 border-0 shadow">
                    <span class="price-badge" style="background: linear-gradient(135deg, #8a8a8a 0%, #000000 100%);">Precio especial</span>
                    <div class="card-body text-center">
                        <div class="curso-icon-circle">
                            <i class="fas ${curso.icono || 'fa-book'}"></i>
                        </div>
                        <h4 class="card-title mb-3">${curso.nombre}</h4>
                        <p>${curso.descripcion || 'Curso especializado'}</p>
                        <ul class="list-unstyled text-start mt-3">
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Contenido práctico</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Certificado incluido</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Acceso de por vida</li>
                        </ul>
                        <button class="btn btn-pagar mt-3" onclick="abrirModalPago('${curso.nombre}', ${JSON.stringify(curso).replace(/'/g, '&#39;')})">
                            <i class="fas fa-shopping-cart"></i> Comprar Ahora
                        </button>
                    </div>
                </div>
            `;
            cursosNormalesContainer.appendChild(cursoHTML);
        });
    }
    
    // Renderizar cursos por nivel
    const cursosNivelesContainer = document.querySelector('#cursosNiveles .row');
    if (cursosNivelesContainer && cursosDisponibles.porNivel) {
        cursosNivelesContainer.innerHTML = '';
        cursosDisponibles.porNivel.forEach(curso => {
            const cursoHTML = document.createElement('div');
            cursoHTML.className = 'col-12 p-2';
            
            let nivelesHTML = '';
            let botonTexto = 'Selecciona un nivel para continuar';
            let botonDisabled = 'disabled';

            if (curso.niveles && curso.niveles.length > 0) {
                curso.niveles.forEach(nivel => {
                    nivelesHTML += `
                        <div class="nivel-option" onclick="seleccionarNivel(this, '${nivel.nivel}', '${curso.nombre}', '${nivel.precio}', '${nivel.stripe_link}')">
                            <strong>${nivel.nivel}</strong><br>
                            <small>$${Number(nivel.precio).toLocaleString('es-MX')} MXN</small>
                        </div>
                    `;
                });
                botonDisabled = '';
            } else {
                nivelesHTML = `
                    <div class="nivel-option disabled">
                        <strong>Sin niveles configurados</strong><br>
                        <small>Agrega precios por nivel en el panel de administración</small>
                    </div>
                `;
                botonTexto = 'Niveles sin configurar';
            }
                
            cursoHTML.innerHTML = `
                <div class="card curso-card h-100 rounded-3 p-4 border-0 shadow">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                <div class="curso-icon-circle">
                                    <i class="fas ${curso.icono || 'fa-book'}"></i>
                                </div>
                            </div>
                            <div class="col-md-10">
                                <h4 class="card-title mb-3">${curso.nombre}</h4>
                                <p>${curso.descripcion || 'Curso con niveles'}</p>
                                
                                <div class="nivel-selector">
                                    ${nivelesHTML}
                                </div>

                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <ul class="list-unstyled">
                                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Contenido completo por nivel</li>
                                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Certificado de competencia</li>
                                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Soporte técnico incluido</li>
                                        </ul>
                                    </div>
                                </div>

                                <div class="text-center mt-3">
                                    <button class="btn btn-pagar" id="btnCurso${curso.id}" ${botonDisabled}>
                                        <i class="fas fa-shopping-cart"></i> ${botonTexto}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            cursosNivelesContainer.appendChild(cursoHTML);
        });
    }
}

function sincronizarPagosDinamicos() {
    preciosPorNivel = {};
    linksPorNivel = {};

    if (cursosDisponibles.porNivel) {
        cursosDisponibles.porNivel.forEach(curso => {
            preciosPorNivel[curso.nombre] = {};
            linksPorNivel[curso.nombre] = {};

            if (curso.niveles && curso.niveles.length > 0) {
                curso.niveles.forEach(nivel => {
                    preciosPorNivel[curso.nombre][nivel.nivel] = Number(nivel.precio);
                    linksPorNivel[curso.nombre][nivel.nivel] = nivel.stripe_link;
                });
            }
        });
    }

    if (cursosDisponibles.normales) {
        cursosDisponibles.normales.forEach(curso => {
            if (curso.stripe_link) {
                stripeLinks[curso.nombre] = curso.stripe_link;
            }
        });
    }
}

function obtenerCursoPorNombre(nombre) {
    if (cursosDisponibles.normales) {
        const curso = cursosDisponibles.normales.find(c => c.nombre === nombre);
        if (curso) return curso;
    }
    if (cursosDisponibles.porNivel) {
        // Buscar coincidencia exacta o por prefijo de nivel
        const cursoBase = cursosDisponibles.porNivel.find(c => c.nombre === nombre || nombre.startsWith(c.nombre + ' -'));
        if (cursoBase) return cursoBase;
    }
    return null;
}

// ============================================================
// CONFIGURACIÓN DE STRIPE (PRECIO NORMAL)
// ============================================================
const stripeLinks = {
    "La tecnología y mi ser": "https://buy.stripe.com/fZu28q3UdccPeN0fCI0x200",
    "Tecnología Mobile en la vida cotidiana": "https://buy.stripe.com/00w28q4Yh1yb0Wa9ek0x201",
    "Seguridad digital para personas comunes": "https://buy.stripe.com/14A00i62l4Kn7ky0HO0x202",
    "Primeros auxilios en TI para Godínez": "https://buy.stripe.com/14AdR862la4H7kygGM0x203",
    "Ofimática con Copilot - Básico": "https://buy.stripe.com/5kQ7sKcqJ90D9sGcqw0x204",
    "Ofimática con Copilot - Intermedio": "https://buy.stripe.com/9B63cu8at1ybfR4gGM0x205",
    "Ofimática con Copilot - Avanzado": "https://buy.stripe.com/dRm8wOgGZekXeN0aio0x206"
};

// ============================================================
// LINKS DE STRIPE POR SOCIO COMERCIAL
// ============================================================
const stripeLinksSociosFallback = {
    "SmPro": { 
        "La tecnología y mi ser": "https://buy.stripe.com/fZu28q3UdccPeN0fCI0x200",
        "Tecnología Mobile en la vida cotidiana": "https://buy.stripe.com/00w28q4Yh1yb0Wa9ek0x201",
        "Seguridad digital para personas comunes": "https://buy.stripe.com/14A00i62l4Kn7ky0HO0x202",
        "Primeros auxilios en TI para Godínez": "https://buy.stripe.com/14AdR862la4H7kygGM0x203",
        "Ofimática con Copilot - Básico": "https://buy.stripe.com/5kQ7sKcqJ90D9sGcqw0x204",
        "Ofimática con Copilot - Intermedio": "https://buy.stripe.com/9B63cu8at1ybfR4gGM0x205",
        "Ofimática con Copilot - Avanzado": "https://buy.stripe.com/dRm8wOgGZekXeN0aio0x206"
    },
    "CaRHi": { 
        "La tecnología y mi ser": "https://buy.stripe.com/fZu28q3UdccPeN0fCI0x200",
        "Tecnología Mobile en la vida cotidiana": "https://buy.stripe.com/00w28q4Yh1yb0Wa9ek0x201",
        "Seguridad digital para personas comunes": "https://buy.stripe.com/14A00i62l4Kn7ky0HO0x202",
        "Primeros auxilios en TI para Godínez": "https://buy.stripe.com/14AdR862la4H7kygGM0x203",
        "Ofimática con Copilot - Básico": "https://buy.stripe.com/5kQ7sKcqJ90D9sGcqw0x204",
        "Ofimática con Copilot - Intermedio": "https://buy.stripe.com/9B63cu8at1ybfR4gGM0x205",
        "Ofimática con Copilot - Avanzado": "https://buy.stripe.com/dRm8wOgGZekXeN0aio0x206"
    },
    "Ricardo Camarena": { 
        "La tecnología y mi ser": "https://buy.stripe.com/fZu28q3UdccPeN0fCI0x200",
        "Tecnología Mobile en la vida cotidiana": "https://buy.stripe.com/00w28q4Yh1yb0Wa9ek0x201",
        "Seguridad digital para personas comunes": "https://buy.stripe.com/14A00i62l4Kn7ky0HO0x202",
        "Primeros auxilios en TI para Godínez": "https://buy.stripe.com/14AdR862la4H7kygGM0x203",
        "Ofimática con Copilot - Básico": "https://buy.stripe.com/5kQ7sKcqJ90D9sGcqw0x204",
        "Ofimática con Copilot - Intermedio": "https://buy.stripe.com/9B63cu8at1ybfR4gGM0x205",
        "Ofimática con Copilot - Avanzado": "https://buy.stripe.com/dRm8wOgGZekXeN0aio0x206"
    }
};
stripeLinksSocios = { ...stripeLinksSociosFallback };

// ============================================================
// PRECIOS POR SOCIO (por ahora igual al precio normal)
// Estructura: preciosPorSocio[socio][curso] = precio
// ============================================================
// Si no carga la DB, estos valores son una copia para evitar errores en el frontend.
const preciosPorSocioFallback = {
    "SmPro": {
        "La tecnología y mi ser": 700,
        "Tecnología Mobile en la vida cotidiana": 700,
        "Seguridad digital para personas comunes": 700,
        "Primeros auxilios en TI para Godínez": 900,
        "Ofimática con Copilot - Básico": 1200,
        "Ofimática con Copilot - Intermedio": 1700,
        "Ofimática con Copilot - Avanzado": 2200
    },
    "CaRHi": {
        "La tecnología y mi ser": 7000,
        "Tecnología Mobile en la vida cotidiana": 7000,
        "Seguridad digital para personas comunes": 7000,
        "Primeros auxilios en TI para Godínez": 9000,
        "Ofimática con Copilot - Básico": 12000,
        "Ofimática con Copilot - Intermedio": 17000,
        "Ofimática con Copilot - Avanzado": 22000
    },
    "Ricardo Camarena": {
        "La tecnología y mi ser": 7000,
        "Tecnología Mobile en la vida cotidiana": 7000,
        "Seguridad digital para personas comunes": 7000,
        "Primeros auxilios en TI para Godínez": 9000,
        "Ofimática con Copilot - Básico": 12000,
        "Ofimática con Copilot - Intermedio": 17000,
        "Ofimática con Copilot - Avanzado": 22000
    }
};
preciosPorSocio = { ...preciosPorSocioFallback };

function cargarSiteConfig() {
    fetch('site_config.json')
        .then(response => response.json())
        .then(config => {
            siteConfig = config || {};
            if (siteConfig.masterClass) {
                const mc = siteConfig.masterClass;
                const titleEl = document.querySelector('.masterclass-card-title');
                const dateEl = document.getElementById('masterClassDate');
                const timeEl = document.getElementById('masterClassTime');
                const descEl = document.getElementById('masterClassDescription');
                const durationEl = document.getElementById('masterClassDuration');
                const modalidadEl = document.getElementById('masterClassModalidad');

                if (titleEl) titleEl.textContent = mc.title || titleEl.textContent;
                if (dateEl) dateEl.textContent = mc.date || dateEl.textContent;
                if (timeEl) timeEl.textContent = mc.time || timeEl.textContent;
                if (descEl) descEl.textContent = mc.description || descEl.textContent;
                if (durationEl) durationEl.textContent = mc.duration || durationEl.textContent;
                if (modalidadEl) modalidadEl.textContent = mc.modalidad ? `Modalidad: ${mc.modalidad}` : modalidadEl.textContent;
            }
            renderEventosCalendario();
        })
        .catch(error => {
            console.warn('No se pudo cargar la configuración del sitio:', error);
        });
}

function renderEventosCalendario() {
    const container = document.getElementById('eventosCalendario');
    if (!container) return;
    container.innerHTML = '';

    const eventos = (siteConfig && siteConfig.calendarEvents) ? siteConfig.calendarEvents : [];
    if (!eventos.length) {
        container.innerHTML = '<div class="alert alert-secondary">No hay eventos programados. Agrega fechas desde el panel de administración.</div>';
        return;
    }

    eventos.forEach(evento => {
        const fechaRaw = evento.fecha || '';
        const horaRaw = evento.hora || '';
        const fechaDate = Date.parse(fechaRaw);
        const fechaTexto = !isNaN(fechaDate)
            ? new Date(fechaDate).toLocaleDateString('es-MX', { day: '2-digit', month: 'long', year: 'numeric' })
            : fechaRaw;
        const horaTexto = horaRaw.includes(':') ? horaRaw : horaRaw;
        const eventoEl = document.createElement('div');
        eventoEl.className = 'event-item';
        eventoEl.innerHTML = `
            <span class="event-date"><i class="fas fa-calendar-day"></i> ${fechaTexto}</span>
            <span class="event-time"><i class="fas fa-clock"></i> ${horaTexto}</span>
            <h6 class="mt-2 mb-1">${evento.titulo}</h6>
            <small class="text-muted">Modalidad: ${evento.modalidad || 'En línea'}</small>
        `;
        container.appendChild(eventoEl);
    });
}

// ========================================
// MASTER CLASS - MODAL
// ========================================
function abrirModalMasterClass() {
    document.getElementById('modalMasterClass').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function cerrarModalMasterClass() {
    document.getElementById('modalMasterClass').classList.remove('active');
    document.body.style.overflow = 'auto';
    document.getElementById('formMasterClass').reset();
}

function enviarMasterClass(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const submitBtn = event.target.querySelector('button[type="submit"]');
    
    const datosMasterClass = obtenerDatosMasterClass();
    formData.append('fecha', datosMasterClass.fecha);
    formData.append('horario', datosMasterClass.horario);
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
    
    fetch('masterclass.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '¡Registro Exitoso!',
                html: `
                    <p><strong>¡Bienvenido a la Master Class!</strong></p>
                    <div style="background: #f0f9ec; padding: 15px; border-radius: 10px; margin: 15px 0;">
                        <p style="margin: 5px 0;"><strong>📅 Fecha:</strong> ${datosMasterClass.fecha}</p>
                        <p style="margin: 5px 0;"><strong>🕐 Horario:</strong> ${datosMasterClass.horario}</p>
                    </div>
                    <p>Hemos enviado un correo de confirmación con:</p>
                    <ul style="text-align: left; display: inline-block; margin: 10px 0;">
                        <li>🔗 Link de acceso a Zoom</li>
                        <li>📋 ID y contraseña de la reunión</li>
                        <li>📚 Información completa del evento</li>
                    </ul>
                    <p style="margin-top: 15px; color: #666; font-size: 14px;">
                        <strong>📧 Revisa tu bandeja de entrada y spam</strong>
                    </p>
                `,
                confirmButtonText: 'Entendido',
                confirmButtonColor: '#4bc712',
                width: '600px'
            });
            cerrarModalMasterClass();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Hubo un problema al procesar tu registro.',
                confirmButtonColor: '#dc3545'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'No se pudo conectar con el servidor.',
            confirmButtonColor: '#dc3545'
        });
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Confirmar Registro';
    });
}

function obtenerDatosMasterClass() {
    if (siteConfig && siteConfig.masterClass) {
        return {
            fecha: siteConfig.masterClass.date || '29 Abril 2026',
            horario: siteConfig.masterClass.time || '18:00 - 20:00 hrs'
        };
    }

    const eventos = document.querySelectorAll('.event-item');
    let fechaMasterClass = '29 Abril 2026';
    let horarioMasterClass = '18:00 - 20:00 hrs';
    
    eventos.forEach(evento => {
        const titulo = evento.querySelector('h6');
        if (titulo && titulo.textContent.toLowerCase().includes('master class')) {
            const fechaElement = evento.querySelector('.event-date');
            if (fechaElement) {
                fechaMasterClass = fechaElement.textContent.replace(/[^\w\sáéíóúÁÉÍÓÚñÑ]/gi, '').trim();
            }
            const horarioElement = evento.querySelector('.event-time');
            if (horarioElement) {
                horarioMasterClass = horarioElement.textContent.replace(/[^\d:\-\s]/g, '').trim();
            }
        }
    });
    return { fecha: fechaMasterClass, horario: horarioMasterClass };
}

// ========================================
// OFIMÁTICA - SELECCIÓN DE NIVEL
// ========================================
function seleccionarNivel(elemento, nivel, cursoNombre, precio, stripeLink) {
    // Quitar selección previa
    document.querySelectorAll('.nivel-option').forEach(opt => opt.classList.remove('active'));
    elemento.classList.add('active');
    
    nivelOfimatica = nivel;
    
    // Habilitar el botón y cambiar el texto (mostrar precio)
    const btnOfimatica = document.getElementById('btnCurso' + cursoNombre.replace(/[^a-zA-Z0-9]/g, ''));
    if (btnOfimatica) {
        btnOfimatica.disabled = false;
        btnOfimatica.innerHTML = `<i class="fas fa-shopping-cart"></i> Comprar Nivel ${nivel} - $${Number(precio).toLocaleString('es-MX')} MXN`;
        btnOfimatica.onclick = () => abrirModalPago(`${cursoNombre} - ${nivel}`, {
            id: 'nivel-' + nivel,
            nombre: cursoNombre,
            tipo: 'por_nivel',
            nivel: nivel,
            precio: precio,
            stripe_link: stripeLink,
            socios: [] // No tiene socios asociados
        });
    }
}

// ========================================
// MODAL DE PAGO
// ========================================
function abrirModalPago(curso, datoCurso = null) {
    cursoActual = curso;
    metodoPagoSeleccionado = '';
    usandoCodigoValido = false;
    datosCodigoValidado = null;
    
    const selectSocio = document.getElementById('socioComercialSelect');
    if (selectSocio) selectSocio.value = '';
    socioComercialSeleccionado = '';
    
    document.getElementById('cursoSeleccionado').textContent = curso;
    document.getElementById('precioTotal').textContent = 'Elige al Socio para el precio';
    document.getElementById('modalPago').classList.add('active');
    document.body.style.overflow = 'hidden';
    
    document.getElementById('btnConfirmarPago').disabled = true;
    document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
    reiniciarCodigo();
    
    if (!datoCurso) {
        datoCurso = obtenerCursoPorNombre(curso);
    }

    // Si el curso tiene socios asociados, poblar el select
    if (datoCurso && datoCurso.socios && datoCurso.socios.length > 0) {
        poblarSelectSociosDelCurso(datoCurso.socios, datoCurso);
        document.getElementById('socioComercialSelect').parentElement.style.display = 'block';
    } else if (datoCurso && !datoCurso.tiene_socio) {
        document.getElementById('socioComercialSelect').parentElement.style.display = 'none';
        if (datoCurso.precio !== null && datoCurso.precio !== undefined && datoCurso.stripe_link) {
            precioActual = Number(datoCurso.precio);
            document.getElementById('precioTotal').textContent = `$${precioActual} MXN`;
            document.getElementById('btnConfirmarPago').disabled = false;
        } else {
            mostrarSinSocioAsignado();
        }
    } else {
        // Comportamiento normal: cargar todos los socios
        poblarSelectSocios();
    }
}
function cerrarModalPago() {
    document.getElementById('modalPago').classList.remove('active');
    document.body.style.overflow = 'auto';
    document.getElementById('formPago').reset();
    reiniciarCodigo();
}

function seleccionarPago(elemento, metodo) {
    document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
    elemento.classList.add('selected');
    metodoPagoSeleccionado = metodo;
}

function reiniciarCodigo() {
    usandoCodigoValido = false;
    datosCodigoValidado = null;
    const feedback = document.getElementById('codigoFeedback');
    if (feedback) feedback.innerHTML = '';
    const codigoInput = document.getElementById('codigoSocioInput');
    if (codigoInput) codigoInput.value = '';
    const btnConfirmar = document.getElementById('btnConfirmarPago');
    if (btnConfirmar) btnConfirmar.disabled = true;
    const precioTotal = document.getElementById('precioTotal');
    if (precioTotal) precioTotal.textContent = 'Elige al Socio para el precio';
    mostrarCodigoInputSegunSocio();
}

function mostrarCodigoInputSegunSocio() {
    const select = document.getElementById('socioComercialSelect');
    const group = document.getElementById('codigoSocioGroup');
    const label = document.getElementById('codigoSocioLabel');
    if (!group || !label) return;

    if (select && select.value) {
        label.textContent = `Ingresa el código de socio para ${select.value} (opcional).`;
        group.classList.remove('d-none');
    } else {
        label.textContent = 'Selecciona un socio comercial para habilitar el código de socio.';
        group.classList.add('d-none');
    }
}

function poblarSelectSociosDelCurso(socios, datoCurso) {
    const select = document.getElementById('socioComercialSelect');
    if (!select) return;
    
    select.innerHTML = '<option value="" disabled>Seleccione una opción</option>';
    
    // Agregar opción para precio directo (general) si existe
    if (datoCurso.precio !== null && datoCurso.precio !== undefined) {
        const optionDirecto = document.createElement('option');
        optionDirecto.value = 'directo';
        optionDirecto.textContent = '💰 Precio general';
        select.appendChild(optionDirecto);
    }
    
    // Solo mostrar socios asociados al curso
    socios.forEach(socio => {
        const option = document.createElement('option');
        option.value = socio.nombre;
        option.textContent = socio.nombre;
        select.appendChild(option);
    });
    
    // Seleccionar precio general por defecto si existe, sino el primer socio
    if (datoCurso.precio !== null && datoCurso.precio !== undefined) {
        select.value = 'directo';
    } else if (socios.length > 0) {
        select.value = socios[0].nombre;
    }
    actualizarPrecioPorSocio();
    
    mostrarCodigoInputSegunSocio();
}

function mostrarSinSocioAsignado() {
    const select = document.getElementById('socioComercialSelect');
    if (select) {
        select.innerHTML = '<option disabled>Este curso no tiene socio asignado aún</option>';
        select.disabled = true;
    }
    
    document.getElementById('precioTotal').textContent = 'Contáctanos para más información';
    const codigoGroup = document.getElementById('codigoSocioGroup');
    if (codigoGroup) codigoGroup.classList.add('d-none');
    
    const btnConfirmar = document.getElementById('btnConfirmarPago');
    if (btnConfirmar) btnConfirmar.disabled = true;
}

function poblarSelectSocios() {
    const select = document.getElementById('socioComercialSelect');
    if (!select) return;
    
    // Filtrar socios que tienen precios para el curso actual o son "SmPro"
    const sociosConPrecio = sociosActivos.filter(socio => {
        // Siempre incluir a SmPro (tiene precios directos)
        if (socio.nombre === 'SmPro') return true;
        // Incluir socios que tienen precio para este curso
        return preciosPorSocio[socio.nombre] && preciosPorSocio[socio.nombre][cursoActual] !== undefined;
    });
    
    // Agregar opción "Sin socio" para precios directos
    select.innerHTML = '<option value="" disabled selected>Seleccione un socio</option>';
    
    // Agregar opción para precio directo (sin socio)
    const optionDirecto = document.createElement('option');
    optionDirecto.value = 'directo';
    optionDirecto.textContent = '💰 Precio directo (sin socio)';
    select.appendChild(optionDirecto);
    
    // Agregar socios filtrados
    sociosConPrecio.forEach(socio => {
        const option = document.createElement('option');
        option.value = socio.nombre;
        option.textContent = socio.nombre;
        select.appendChild(option);
    });
    
    // Si hay precio directo disponible, seleccionarlo por defecto
    if (buscarPrecioDirecto(cursoActual) !== null) {
        select.value = 'directo';
        actualizarPrecioPorSocio();
    }
    
    mostrarCodigoInputSegunSocio();
}

function cargarDatosSocios() {
    fetch('obtener_socios.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                sociosActivos = data.socios || [];
                preciosPorSocio = {};
                stripeLinksSocios = {};
                (data.socioCursos || []).forEach(entry => {
                    if (!preciosPorSocio[entry.socio_nombre]) {
                        preciosPorSocio[entry.socio_nombre] = {};
                    }
                    if (!stripeLinksSocios[entry.socio_nombre]) {
                        stripeLinksSocios[entry.socio_nombre] = {};
                    }
                    preciosPorSocio[entry.socio_nombre][entry.curso_nombre] = Number(entry.precio);
                    stripeLinksSocios[entry.socio_nombre][entry.curso_nombre] = entry.stripe_link;
                });
                
                // Cargar precios de cursos por nivel (SmPro directo)
                preciosPorNivel = {};
                linksPorNivel = {};
                (data.cursoNivel || []).forEach(entry => {
                    const cursoCompleto = `${entry.curso_nombre} - ${entry.nivel_nombre}`;
                    preciosPorNivel[entry.curso_nombre] = preciosPorNivel[entry.curso_nombre] || {};
                    preciosPorNivel[entry.curso_nombre][entry.nivel_nombre] = Number(entry.precio);
                    linksPorNivel[entry.curso_nombre] = linksPorNivel[entry.curso_nombre] || {};
                    linksPorNivel[entry.curso_nombre][entry.nivel_nombre] = entry.stripe_link;
                });
                
                poblarSelectSocios();
            } else {
                console.warn('No se pudo cargar la lista de socios:', data.message);
            }
        })
        .catch(error => {
            console.error('Error cargando socios activos:', error);
        });
}

function validarCodigoSocio() {
    const codigo = document.getElementById('codigoSocioInput').value.trim();
    const feedback = document.getElementById('codigoFeedback');
    const btn = document.getElementById('validarCodigoBtn');

    if (!codigo) {
        if (feedback) feedback.innerHTML = '<span class="text-danger">Ingresa un código de socio.</span>';
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Validando';

    fetch('validar_codigo.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ codigo, curso: cursoActual })
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success' && data.data) {
            usandoCodigoValido = true;
            datosCodigoValidado = data.data;
            precioActual = Number(data.data.precio);
            socioComercialSeleccionado = data.data.socio_nombre;
            const selectSocio = document.getElementById('socioComercialSelect');
            if (selectSocio) selectSocio.value = data.data.socio_nombre;
            document.getElementById('precioTotal').textContent = `Código válido - $${precioActual} MXN`;
            if (feedback) feedback.innerHTML = `<span class="text-success">Código válido para ${data.data.socio_nombre}. Se aplicará el precio de socio y se usará la liga Stripe asociada.</span>`;
            document.getElementById('btnConfirmarPago').disabled = false;
            mostrarCodigoInputSegunSocio();
        } else {
            usandoCodigoValido = false;
            datosCodigoValidado = null;
            if (feedback) feedback.innerHTML = `<span class="text-danger">${data.message || 'Código inválido, expirado o no aplica para el curso.'}</span>`;
            const selectSocio = document.getElementById('socioComercialSelect');
            if (selectSocio) selectSocio.value = '';
            document.getElementById('precioTotal').textContent = 'Elige al Socio para el precio';
            document.getElementById('btnConfirmarPago').disabled = true;
            mostrarCodigoInputSegunSocio();
        }
    })
    .catch(error => {
        console.error('Error al validar código:', error);
        if (feedback) feedback.innerHTML = '<span class="text-danger">Error al validar el código. Intenta de nuevo más tarde.</span>';
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check"></i> Validar';
    });
}

// Evento para actualizar precio cuando cambia el socio en el select
function actualizarPrecioPorSocio() {
    const select = document.getElementById('socioComercialSelect');
    if (!select) return;
    
    const socio = select.value;
    
    if (usandoCodigoValido && datosCodigoValidado && socio !== datosCodigoValidado.socio_nombre) {
        reiniciarCodigo();
    }

    socioComercialSeleccionado = socio;
    mostrarCodigoInputSegunSocio();
    
    const btnConfirmar = document.getElementById('btnConfirmarPago');
    
    // Caso: Precio directo (sin socio)
    if (socio === 'directo') {
        let precio = buscarPrecioDirecto(cursoActual);
        if (precio !== null) {
            precioActual = precio;
            document.getElementById('precioTotal').textContent = `$${precioActual} MXN`;
            btnConfirmar.disabled = false;
        } else {
            document.getElementById('precioTotal').textContent = 'Precio no disponible para este curso.';
            btnConfirmar.disabled = true;
        }
        return;
    }
    
    // Caso: Sin socio seleccionado
    if (!socio) {
        const cursoData = obtenerCursoPorNombre(cursoActual);
        if (cursoData && cursoData.precio !== null && cursoData.precio !== undefined) {
            precioActual = Number(cursoData.precio);
            document.getElementById('precioTotal').textContent = `$${precioActual} MXN`;
            btnConfirmar.disabled = false;
            return;
        }

        // Buscar precio directo (cursos por nivel)
        let precio = buscarPrecioDirecto(cursoActual);
        if (precio !== null) {
            precioActual = precio;
            document.getElementById('precioTotal').textContent = `$${precioActual} MXN`;
            btnConfirmar.disabled = false;
        } else {
            document.getElementById('precioTotal').textContent = 'Elige al Socio para el precio';
            btnConfirmar.disabled = true;
        }
        return;
    }
    
    // Caso: Socio comercial seleccionado
    let precio = null;
    if (preciosPorSocio[socio] && preciosPorSocio[socio][cursoActual] !== undefined) {
        precio = preciosPorSocio[socio][cursoActual];
    }
    
    if (precio === null || precio === undefined) {
        // Buscar precio directo si no hay precio de socio
        precio = buscarPrecioDirecto(cursoActual);
        if (precio !== null) {
            precioActual = precio;
            document.getElementById('precioTotal').textContent = `$${precioActual} MXN`;
            btnConfirmar.disabled = false;
        } else {
            document.getElementById('precioTotal').textContent = 'Precio no disponible. Agrega precio y link en Socios y Precios para este socio y curso.';
            btnConfirmar.disabled = true;
        }
    } else {
        if (!usandoCodigoValido) {
            precioActual = precio;
        }
        document.getElementById('precioTotal').textContent = `$${precioActual} MXN`;
        btnConfirmar.disabled = false;
    }
}

// Buscar precio directo en preciosPorNivel (para cursos por nivel sin socio)
function buscarPrecioDirecto(curso) {
    // Para cursos por nivel como "Ofimática con Copilot - Básico"
    for (const cursoBase in preciosPorNivel) {
        if (curso.includes(cursoBase)) {
            for (const nivel in preciosPorNivel[cursoBase]) {
                if (curso.includes(nivel)) {
                    return preciosPorNivel[cursoBase][nivel];
                }
            }
        }
    }
    return null;
}

// Obtener link de Stripe para curso por nivel
function obtenerLinkNivel(curso) {
    for (const cursoBase in linksPorNivel) {
        if (curso.includes(cursoBase)) {
            for (const nivel in linksPorNivel[cursoBase]) {
                if (curso.includes(nivel)) {
                    return linksPorNivel[cursoBase][nivel];
                }
            }
        }
    }
    return null;
}

function procesarPago(event) {
    event.preventDefault();
    
    if (!metodoPagoSeleccionado) {
        Swal.fire({
            icon: 'warning',
            title: 'Método de pago',
            text: 'Por favor selecciona un método de pago',
            confirmButtonColor: '#4bc712'
        });
        return;
    }
    
    const nombre = document.getElementById('nombrePago').value;
    const email = document.getElementById('correoPago').value;
    const selectSocio = document.getElementById('socioComercialSelect');
    const socio = selectSocio ? selectSocio.value : '';
    
    if (!nombre || !email || (!socio && !usandoCodigoValido)) {
        Swal.fire({
            icon: 'warning',
            title: 'Datos incompletos',
            text: 'Por favor completa todos los campos obligatorios',
            confirmButtonColor: '#4bc712'
        });
        return;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        Swal.fire({
            icon: 'warning',
            title: 'Correo inválido',
            text: 'Por favor ingresa un correo electrónico válido',
            confirmButtonColor: '#4bc712'
        });
        return;
    }
    
    // Determinar link de Stripe según código válido o socio seleccionado
    let stripeLink = null;
    if (usandoCodigoValido && datosCodigoValidado && datosCodigoValidado.stripe_link) {
        stripeLink = datosCodigoValidado.stripe_link;
    } else if (socio && socio !== 'directo') {
        if (stripeLinksSocios[socio] && stripeLinksSocios[socio][cursoActual]) {
            stripeLink = stripeLinksSocios[socio][cursoActual];
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error de configuración',
                text: 'No se encontró el enlace de Stripe para este socio comercial y curso. Verifica en Socios y Precios.',
                confirmButtonColor: '#dc3545'
            });
            return;
        }
    } else {
        const cursoData = obtenerCursoPorNombre(cursoActual);
        if (cursoData && cursoData.stripe_link) {
            stripeLink = cursoData.stripe_link;
        }
        // Buscar link directo (cursos por nivel) o usar fallback
        stripeLink = stripeLink || obtenerLinkNivel(cursoActual) || stripeLinks[cursoActual] || null;
    }
    
    if (!stripeLink) {
        Swal.fire({
            icon: 'error',
            title: 'Error de configuración',
            text: 'No se encontró el enlace de Stripe para este curso. Configura los precios en el admin.',
            confirmButtonColor: '#dc3545'
        });
        return;
    }
    
    const btn = document.getElementById('btnConfirmarPago');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
    
    const studentData = {
        curso: cursoActual,
        precio: precioActual,
        nombre: nombre,
        email: email,
        socioComercial: usandoCodigoValido && datosCodigoValidado ? datosCodigoValidado.socio_nombre : socio
    };
    
    const formData = new FormData();
    formData.append('nombre', nombre);
    formData.append('correo', email);
    formData.append('curso', cursoActual);
    formData.append('precio', precioActual);
    formData.append('socioComercial', usandoCodigoValido && datosCodigoValidado ? datosCodigoValidado.socio_nombre : socio);
    formData.append('metodoPago', metodoPagoSeleccionado);

    fetch('notificar_compra.php', {
        method: 'POST',
        body: formData
    })
    .catch(error => console.warn('No se pudo notificar al admin:', error))
    .finally(() => {
        const encodedData = btoa(JSON.stringify(studentData));
        const finalStripeLink = `${stripeLink}?client_reference_id=${encodedData}`;
        setTimeout(() => {
            window.location.href = finalStripeLink;
        }, 400);
    });
}

// ========================================
// INICIALIZACIÓN
// ========================================
document.addEventListener('DOMContentLoaded', function() {
    // Cerrar modales al hacer clic fuera
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Escape cierra modales
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                modal.classList.remove('active');
                document.body.style.overflow = 'auto';
            });
        }
    });
    
    // Año en footer
    const yearElement = document.getElementById('year');
    if (yearElement) {
        yearElement.textContent = new Date().getFullYear();
    }
    
    // Cargar configuración del sitio, socios y cursos
    cargarSiteConfig();
    cargarDatosSocios();
    cargarCursosDesdeAPI();
    
    // Evento para cambio de socio en el select del modal de pago
    const selectSocio = document.getElementById('socioComercialSelect');
    if (selectSocio) {
        selectSocio.addEventListener('change', actualizarPrecioPorSocio);
    }

    // Cargar configuración del sitio y socios activos
    cargarSiteConfig();
    cargarDatosSocios();
    
    // Cargar configuración del sitio (masterclass y calendario)
    cargarConfiguracionSitio();
    
    // Parámetros de URL (cancelado / éxito)
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('canceled') === 'true') {
        Swal.fire({
            icon: 'info',
            title: 'Pago cancelado',
            text: 'El proceso de pago ha sido cancelado. Puedes intentarlo nuevamente.',
            confirmButtonColor: '#4bc712'
        });
    }
    if (urlParams.get('success') === 'true') {
        Swal.fire({
            icon: 'success',
            title: '¡Pago exitoso!',
            text: 'Tu inscripción ha sido confirmada. Recibirás un correo con los detalles.',
            confirmButtonColor: '#4bc712'
        });
    }
});