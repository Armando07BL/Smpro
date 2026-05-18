let cursoActual = "";
let precioActual = 0;
let metodoPagoSeleccionado = "";
let cursoActualMeta = null;
let usandoCodigoValido = false;
let datosCodigoValidado = null;
let siteConfig = null;

const cursosDisponibles = {
    normales: [],
    porNivel: []
};

function formatearMoneda(valor) {
    const numero = Number(valor || 0);
    return `$${numero.toLocaleString("es-MX", { minimumFractionDigits: 0, maximumFractionDigits: 2 })} MXN`;
}

// FIX: Parse YYYY-MM-DD dates by splitting manually to avoid UTC midnight → local timezone shift.
// Previously, new Date("2026-04-29") was treated as UTC 00:00, which in Mexico City (UTC-6)
// became April 28 at 18:00 — causing the date to display one day early.
function normalizarFecha(fecha) {
    if (!fecha) {
        return "";
    }

    // If the value is already in YYYY-MM-DD format, parse parts directly to avoid UTC offset.
    const isoMatch = fecha.match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (isoMatch) {
        const year  = parseInt(isoMatch[1], 10);
        const month = parseInt(isoMatch[2], 10) - 1; // months are 0-indexed
        const day   = parseInt(isoMatch[3], 10);
        const date  = new Date(year, month, day); // local time, no UTC shift
        return date.toLocaleDateString("es-MX", {
            day: "numeric",
            month: "long",
            year: "numeric"
        });
    }

    // Fallback for other formats (e.g. already a readable string like "29 de Abril 2026")
    const timestamp = Date.parse(fecha);
    if (!isNaN(timestamp)) {
        return new Date(timestamp).toLocaleDateString("es-MX", {
            day: "numeric",
            month: "long",
            year: "numeric"
        });
    }

    return fecha;
}

function obtenerCursoPorNombre(nombre) {
    const cursoNormal = cursosDisponibles.normales.find((curso) => curso.nombre === nombre);
    if (cursoNormal) {
        return cursoNormal;
    }

    return cursosDisponibles.porNivel.find((curso) => nombre === curso.nombre || nombre.startsWith(`${curso.nombre} - `)) || null;
}

function obtenerPrecioDirecto(datoCurso, nivelSeleccionado = null) {
    if (!datoCurso) {
        return null;
    }

    if (nivelSeleccionado) {
        const nivel = (datoCurso.niveles || []).find((item) => item.nivel === nivelSeleccionado);
        return nivel ? Number(nivel.precio) : null;
    }

    if (datoCurso.precio !== null && datoCurso.precio !== undefined && datoCurso.precio !== "") {
        return Number(datoCurso.precio);
    }

    return null;
}

function obtenerStripeDirecto(datoCurso, nivelSeleccionado = null) {
    if (!datoCurso) {
        return null;
    }

    if (nivelSeleccionado) {
        const nivel = (datoCurso.niveles || []).find((item) => item.nivel === nivelSeleccionado);
        return nivel ? nivel.stripe_link : null;
    }

    return datoCurso.stripe_link || null;
}

function actualizarMasterclassEnDOM(masterClass) {
    const titleElement = document.getElementById("masterClassTitle");
    const dateElement = document.getElementById("masterClassDate");
    const timeElement = document.getElementById("masterClassTime");
    const descElement = document.getElementById("masterClassDescription");
    const durationElement = document.getElementById("masterClassDuration");
    const modalidadElement = document.getElementById("masterClassModalidad");

    if (titleElement && masterClass.title) titleElement.textContent = masterClass.title;
    if (dateElement && masterClass.date) dateElement.textContent = normalizarFecha(masterClass.date);
    if (timeElement && masterClass.time) timeElement.textContent = `${masterClass.time} hrs`;
    if (descElement && masterClass.description) descElement.textContent = masterClass.description;
    if (durationElement && masterClass.duration) durationElement.textContent = masterClass.duration;
    if (modalidadElement && masterClass.modalidad) modalidadElement.textContent = `Modalidad: ${masterClass.modalidad}`;
}

function actualizarCalendarioEnDOM(eventos) {
    const container = document.getElementById("eventosCalendario");
    if (!container) {
        return;
    }

    container.innerHTML = "";

    if (!Array.isArray(eventos) || !eventos.length) {
        container.innerHTML = '<div class="alert alert-secondary">No hay eventos programados por ahora.</div>';
        return;
    }

    eventos.forEach((evento) => {
        const tipo = (evento.tipo || "evento").toString().toLowerCase();
        const tipoLabel = ({
            masterclass: "Master Class",
            curso: "Curso",
            taller: "Taller",
            webinar: "Webinar",
            evento: "Evento"
        })[tipo] || "Evento";
        const eventDiv = document.createElement("div");
        eventDiv.className = "event-item";
        eventDiv.innerHTML = `
            <span class="badge bg-success mb-2">${tipoLabel}</span><br>
            <span class="event-date"><i class="fas fa-calendar-day"></i> ${normalizarFecha(evento.fecha)}</span>
            <span class="event-time"><i class="fas fa-clock"></i> ${evento.hora || ""}</span>
            <h6 class="mt-2 mb-1">${evento.titulo || "Evento"}</h6>
            <small class="text-muted">Modalidad: ${evento.modalidad || "En linea"}</small>
        `;
        container.appendChild(eventDiv);
    });
}

function cargarConfiguracionSitio() {
    return fetch("obtener_configuracion_sitio.php")
        .then((response) => response.json())
        .then((data) => {
            if (!data || data.success === false) {
                throw new Error((data && data.error) || "No se pudo cargar la configuración del sitio.");
            }
            siteConfig = data || {};
            if (siteConfig.masterClass) {
                actualizarMasterclassEnDOM(siteConfig.masterClass);
            }
            actualizarCalendarioEnDOM(siteConfig.calendarEvents || []);
        })
        .catch((error) => {
            console.error("Error cargando configuracion del sitio:", error);
        });
}

function crearBotonCompra(curso, datoCurso) {
    const button = document.createElement("button");
    button.className = "btn btn-pagar mt-3";
    button.innerHTML = '<i class="fas fa-shopping-cart"></i> Comprar Ahora';
    button.addEventListener("click", () => abrirModalPago(curso, datoCurso));
    return button;
}

function renderizarCursosEnDOM() {
    const cursosNormalesContainer = document.querySelector("#cursosNormales .row");
    const cursosNivelesContainer = document.querySelector("#cursosNiveles .row");

    if (cursosNormalesContainer) {
        cursosNormalesContainer.innerHTML = "";

        cursosDisponibles.normales.forEach((curso) => {
            const column = document.createElement("div");
            column.className = "col-12 col-lg-6 p-2";
            
            // Determinar qué mostrar: imagen o icono de fallback
            let imagenHTML = '';
            if (curso.imagen_url) {
                imagenHTML = `<img src="${curso.imagen_url}" alt="${curso.nombre}" style="width: 100%; height: 200px; object-fit: cover; border-radius: 8px; margin-bottom: 15px;">`;
            } else {
                imagenHTML = `<div class="curso-icon-circle" style="margin-bottom: 15px;"><i class="fas ${curso.icono || "fa-book"}"></i></div>`;
            }
            
            column.innerHTML = `
                <div class="card curso-card h-100 rounded-3 p-4 border-0 shadow">
                    <div class="card-body text-center">
                        ${imagenHTML}
                        <h4 class="card-title mb-3">${curso.nombre}</h4>
                        <p>${curso.descripcion || "Curso especializado"}</p>
                        <ul class="list-unstyled text-start mt-3">
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Contenido practico</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Certificado incluido</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Acceso de por vida</li>
                        </ul>
                    </div>
                </div>
            `;

            column.querySelector(".card-body").appendChild(crearBotonCompra(curso.nombre, curso));
            cursosNormalesContainer.appendChild(column);
        });
    }

    if (cursosNivelesContainer) {
        cursosNivelesContainer.innerHTML = "";

        cursosDisponibles.porNivel.forEach((curso) => {
            const column = document.createElement("div");
            column.className = "col-12 p-2";

            // Determinar qué mostrar: imagen o icono de fallback
            let imagenHTML = '';
            if (curso.imagen_url) {
                imagenHTML = `<img src="${curso.imagen_url}" alt="${curso.nombre}" style="width: 100%; height: 150px; object-fit: cover; border-radius: 8px;">`;
            } else {
                imagenHTML = `<div class="curso-icon-circle"><i class="fas ${curso.icono || "fa-book"}"></i></div>`;
            }

            column.innerHTML = `
                <div class="card curso-card h-100 rounded-3 p-4 border-0 shadow">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center">
                                ${imagenHTML}
                            </div>
                            <div class="col-md-10">
                                <h4 class="card-title mb-3">${curso.nombre}</h4>
                                <p>${curso.descripcion || "Curso con niveles"}</p>
                                <div class="nivel-selector"></div>
                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <ul class="list-unstyled">
                                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Contenido completo por nivel</li>
                                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Certificado de competencia</li>
                                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Soporte tecnico incluido</li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="text-center mt-3">
                                    <button class="btn btn-pagar" id="btnCurso${curso.nombre.replace(/[^a-zA-Z0-9]/g, "")}" disabled>
                                        <i class="fas fa-shopping-cart"></i> Selecciona un nivel para continuar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            const selector = column.querySelector(".nivel-selector");
            if (Array.isArray(curso.niveles) && curso.niveles.length) {
                curso.niveles.forEach((nivel) => {
                    const option = document.createElement("div");
                    option.className = "nivel-option";
                    option.innerHTML = `<strong>${nivel.nivel}</strong>`;
                    option.addEventListener("click", () => seleccionarNivel(option, nivel, curso));
                    selector.appendChild(option);
                });
            } else {
                selector.innerHTML = `
                    <div class="nivel-option disabled">
                        <strong>Sin niveles configurados</strong><br>
                        <small>Agrega precios por nivel en el panel de administracion</small>
                    </div>
                `;
            }

            cursosNivelesContainer.appendChild(column);
        });
    }
}

function cargarCursosDesdeAPI() {
    return fetch("obtener_cursos.php")
        .then((response) => response.json())
        .then((data) => {
            if (!data.success) {
                throw new Error(data.error || "No se pudieron cargar los cursos.");
            }

            cursosDisponibles.normales = Array.isArray(data.cursos_normales) ? data.cursos_normales : [];
            cursosDisponibles.porNivel = Array.isArray(data.cursos_por_nivel) ? data.cursos_por_nivel : [];
            renderizarCursosEnDOM();
        })
        .catch((error) => {
            console.error("Error cargando cursos:", error);
            const mensaje = '<div class="col-12"><div class="alert alert-danger">No se pudieron cargar los cursos en este momento.</div></div>';
            const normales = document.querySelector("#cursosNormales .row");
            const niveles = document.querySelector("#cursosNiveles .row");
            if (normales) normales.innerHTML = mensaje;
            if (niveles) niveles.innerHTML = mensaje;
        });
}

function obtenerDatosMasterClass() {
    if (siteConfig && siteConfig.masterClass) {
        return {
            fecha: siteConfig.masterClass.date || "",
            horario: siteConfig.masterClass.time || ""
        };
    }

    return { fecha: "", horario: "" };
}

function abrirModalMasterClass() {
    document.getElementById("modalMasterClass").classList.add("active");
    document.body.style.overflow = "hidden";
}

function cerrarModalMasterClass() {
    document.getElementById("modalMasterClass").classList.remove("active");
    document.body.style.overflow = "auto";
    document.getElementById("formMasterClass").reset();
}

function enviarMasterClass(event) {
    event.preventDefault();

    const form = event.target;
    const formData = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const datosMasterClass = obtenerDatosMasterClass();

    formData.append("fecha", datosMasterClass.fecha);
    formData.append("horario", datosMasterClass.horario);

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';

    fetch("masterclass.php", {
        method: "POST",
        body: formData
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.status !== "success") {
                throw new Error(data.message || "No se pudo completar el registro.");
            }

            Swal.fire({
                icon: "success",
                title: "Registro exitoso",
                text: "Tu registro a la Master Class fue confirmado. Revisa tu correo.",
                confirmButtonColor: "#4bc712"
            });

            cerrarModalMasterClass();
        })
        .catch((error) => {
            Swal.fire({
                icon: "error",
                title: "Error",
                text: error.message || "No se pudo completar el registro.",
                confirmButtonColor: "#dc3545"
            });
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Confirmar Registro';
        });
}

function seleccionarNivel(elemento, nivelData, cursoData) {
    const nivel = nivelData.nivel;
    const cursoNombre = cursoData.nombre;
    const precio = nivelData.precio;
    const stripeLink = nivelData.stripe_link;
    const selector = elemento.closest(".nivel-selector");
    if (selector) {
        selector.querySelectorAll(".nivel-option").forEach((option) => option.classList.remove("active"));
    }
    elemento.classList.add("active");

    const button = document.getElementById(`btnCurso${cursoNombre.replace(/[^a-zA-Z0-9]/g, "")}`);
    const cursoBase = obtenerCursoPorNombre(cursoNombre);

    if (button) {
        button.disabled = false;
        button.innerHTML = `<i class="fas fa-shopping-cart"></i> Comprar Nivel ${nivel}`;
        button.onclick = () => abrirModalPago(`${cursoNombre} - ${nivel}`, {
            ...cursoBase,
            nombre: cursoNombre,
            nivelSeleccionado: nivel,
            level_id: Number(nivelData.id_nivel || 0),
            precio: Number(precio),
            stripe_link: stripeLink
        });
    }
}

function reiniciarCodigo() {
    usandoCodigoValido = false;
    datosCodigoValidado = null;

    const feedback = document.getElementById("codigoFeedback");
    const codigoInput = document.getElementById("codigoSocioInput");

    if (feedback) feedback.innerHTML = "";
    if (codigoInput) codigoInput.value = "";
}

function actualizarEtiquetaCodigo(selectValue, mostrar = false) {
    const group = document.getElementById("codigoSocioGroup");
    const label = document.getElementById("codigoSocioLabel");

    if (!group || !label) {
        return;
    }

    if (mostrar && selectValue && selectValue !== "directo") {
        label.textContent = `Ingresa el código de socio para ${selectValue}.`;
        group.classList.remove("d-none");
    } else {
        group.classList.add("d-none");
    }
}

function comprobarCodigoSocioDisponible() {
    const select = document.getElementById("socioComercialSelect");
    if (!select) {
        return;
    }

    const socioSeleccionado = select.value;
    const datoCurso = obtenerCursoPorNombre(cursoActual);
    const nivelSeleccionado = datoCurso && cursoActual.startsWith(`${datoCurso.nombre} - `)
        ? cursoActual.slice(datoCurso.nombre.length + 3)
        : (datoCurso && datoCurso.nivelSeleccionado ? datoCurso.nivelSeleccionado : null);

    if (!socioSeleccionado || socioSeleccionado === "directo") {
        reiniciarCodigo();
        actualizarEtiquetaCodigo(socioSeleccionado, false);
        return;
    }

    fetch("obtener_codigo_disponible.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            socio: socioSeleccionado,
            curso: cursoActual,
            nivel: nivelSeleccionado
        })
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.status === "success" && data.hay_codigo) {
                reiniciarCodigo();
                actualizarEtiquetaCodigo(socioSeleccionado, true);
            } else {
                reiniciarCodigo();
                actualizarEtiquetaCodigo(socioSeleccionado, false);
            }
        })
        .catch(() => {
            reiniciarCodigo();
            actualizarEtiquetaCodigo(socioSeleccionado, false);
        });
}

function poblarSelectSocios(datoCurso, nivelSeleccionado = null) {
    const select = document.getElementById("socioComercialSelect");
    const wrapper = select ? select.closest(".mb-3") : null;
    if (!select) {
        return;
    }

    const socios = Array.isArray(datoCurso && datoCurso.socios) ? datoCurso.socios : [];
    const precioDirecto = obtenerPrecioDirecto(datoCurso, nivelSeleccionado);

    select.disabled = false;
    select.innerHTML = "";

    let tieneSocios = socios.length > 0;
    if (precioDirecto !== null) {
        const optionDirecto = document.createElement("option");
        optionDirecto.value = "directo";
        optionDirecto.textContent = "Compra directa";
        select.appendChild(optionDirecto);
    }

    socios.forEach((socio) => {
        const option = document.createElement("option");
        option.value = socio.nombre;
        option.textContent = socio.nombre;
        select.appendChild(option);
    });

    if (!tieneSocios && precioDirecto !== null) {
        if (wrapper) wrapper.style.display = "none";
        select.value = "directo";
        actualizarEtiquetaCodigo("", false);
        return;
    }

    if (!tieneSocios && precioDirecto === null) {
        if (wrapper) wrapper.style.display = "none";
        select.value = "";
        actualizarEtiquetaCodigo("", false);
        return;
    }

    if (wrapper) wrapper.style.display = "block";

    if (precioDirecto !== null) {
        select.value = "directo";
    } else if (socios.length) {
        select.value = socios[0].nombre;
    }

    actualizarEtiquetaCodigo(select.value, false);
    comprobarCodigoSocioDisponible();
}

function actualizarPrecioPorSocio() {
    const select = document.getElementById("socioComercialSelect");
    const precioTotal = document.getElementById("precioTotal");
    const btnConfirmar = document.getElementById("btnConfirmarPago");
    const datoCurso = obtenerCursoPorNombre(cursoActual);
    const nivelSeleccionado = datoCurso && cursoActual.startsWith(`${datoCurso.nombre} - `)
        ? cursoActual.slice(datoCurso.nombre.length + 3)
        : (datoCurso && datoCurso.nivelSeleccionado ? datoCurso.nivelSeleccionado : null);
    const precioDirecto = obtenerPrecioDirecto(datoCurso, nivelSeleccionado);

    if (!select || !precioTotal || !btnConfirmar) {
        return;
    }

    if (usandoCodigoValido && datosCodigoValidado && select.value !== datosCodigoValidado.socio_nombre) {
        reiniciarCodigo();
    }

    if (!usandoCodigoValido && precioDirecto !== null && (!select.value || select.value === "directo")) {
        precioActual = precioDirecto;
        precioTotal.textContent = formatearMoneda(precioActual);
        btnConfirmar.disabled = false;
        actualizarEtiquetaCodigo(select.value, false);
        return;
    }

    if (!usandoCodigoValido && (!select.value || select.value === "directo")) {
        precioTotal.textContent = "Elige al Socio para el precio";
        btnConfirmar.disabled = true;
        actualizarEtiquetaCodigo(select.value, false);
        return;
    }

    const precio = usandoCodigoValido && datosCodigoValidado
        ? Number(datosCodigoValidado.precio)
        : precioDirecto;

    if (precio === null) {
        precioTotal.textContent = "Precio no disponible";
        btnConfirmar.disabled = true;
        actualizarEtiquetaCodigo(select.value, false);
        return;
    }

    precioActual = Number(precio);
    precioTotal.textContent = formatearMoneda(precioActual);
    btnConfirmar.disabled = false;
    actualizarEtiquetaCodigo(select.value, false);
}

function abrirModalPago(curso, datoCurso = null) {
    cursoActual = curso;
    metodoPagoSeleccionado = "";
    usandoCodigoValido = false;
    datosCodigoValidado = null;

    const resolvedCurso = datoCurso || obtenerCursoPorNombre(curso);
    cursoActualMeta = resolvedCurso ? {
        courseId: Number(resolvedCurso.id || 0),
        levelId: resolvedCurso.level_id ? Number(resolvedCurso.level_id) : null,
        levelName: resolvedCurso.nivelSeleccionado || null
    } : null;
    const modal = document.getElementById("modalPago");
    const cursoSeleccionado = document.getElementById("cursoSeleccionado");
    const btnConfirmar = document.getElementById("btnConfirmarPago");

    cursoSeleccionado.textContent = curso;
    document.getElementById("formPago").reset();
    document.getElementById("precioTotal").textContent = "Elige al Socio para el precio";
    btnConfirmar.disabled = true;
    document.querySelectorAll(".payment-option").forEach((option) => option.classList.remove("selected"));

    reiniciarCodigo();
    poblarSelectSocios(resolvedCurso, resolvedCurso ? resolvedCurso.nivelSeleccionado : null);
    actualizarPrecioPorSocio();

    modal.classList.add("active");
    document.body.style.overflow = "hidden";
}

function cerrarModalPago() {
    document.getElementById("modalPago").classList.remove("active");
    document.body.style.overflow = "auto";
    document.getElementById("formPago").reset();
    reiniciarCodigo();
}

function seleccionarPago(elemento, metodo) {
    document.querySelectorAll(".payment-option").forEach((option) => option.classList.remove("selected"));
    elemento.classList.add("active");
    metodoPagoSeleccionado = metodo;
}

function validarCodigoSocio() {
    const codigo = document.getElementById("codigoSocioInput").value.trim();
    const feedback = document.getElementById("codigoFeedback");
    const btn = document.getElementById("validarCodigoBtn");

    if (!codigo) {
        feedback.innerHTML = '<span class="text-danger">Ingresa un codigo de socio.</span>';
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Validando';

    fetch("validar_codigo.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ codigo, curso: cursoActual })
    })
        .then((response) => response.json())
        .then((data) => {
            if (data.status !== "success" || !data.data) {
                throw new Error(data.message || "Codigo invalido, expirado o no compatible con el curso.");
            }

            usandoCodigoValido = true;
            datosCodigoValidado = data.data;
            precioActual = Number(data.data.precio);
            document.getElementById("precioTotal").textContent = `Codigo valido - ${formatearMoneda(precioActual)}`;
            document.getElementById("btnConfirmarPago").disabled = false;

            const select = document.getElementById("socioComercialSelect");
            if (select && data.data.socio_nombre) {
                select.value = data.data.socio_nombre;
                actualizarEtiquetaCodigo(data.data.socio_nombre);
            }

            feedback.innerHTML = `<span class="text-success">Codigo valido para ${data.data.socio_nombre}.</span>`;
        })
        .catch((error) => {
            usandoCodigoValido = false;
            datosCodigoValidado = null;
            feedback.innerHTML = `<span class="text-danger">${error.message}</span>`;
            actualizarPrecioPorSocio();
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check"></i> Validar';
        });
}

function procesarPago(event) {
    event.preventDefault();

    if (!metodoPagoSeleccionado) {
        Swal.fire({
            icon: "warning",
            title: "Metodo de pago",
            text: "Selecciona un metodo de pago.",
            confirmButtonColor: "#4bc712"
        });
        return;
    }

    const nombre = document.getElementById("nombrePago").value.trim();
    const email = document.getElementById("correoPago").value.trim();
    const socio = document.getElementById("socioComercialSelect").value || "directo";

    if (!nombre || !email) {
        Swal.fire({
            icon: "warning",
            title: "Datos incompletos",
            text: "Completa nombre y correo para continuar.",
            confirmButtonColor: "#4bc712"
        });
        return;
    }

    const datoCurso = obtenerCursoPorNombre(cursoActual);
    const nivelSeleccionado = datoCurso && cursoActual.startsWith(`${datoCurso.nombre} - `)
        ? cursoActual.slice(datoCurso.nombre.length + 3)
        : (datoCurso && datoCurso.nivelSeleccionado ? datoCurso.nivelSeleccionado : null);
    const courseId = cursoActualMeta && cursoActualMeta.courseId ? cursoActualMeta.courseId : Number(datoCurso && datoCurso.id ? datoCurso.id : 0);
    const levelId = cursoActualMeta && cursoActualMeta.levelId ? cursoActualMeta.levelId : null;

    let stripeLink = null;
    if (usandoCodigoValido && datosCodigoValidado && datosCodigoValidado.stripe_link) {
        stripeLink = datosCodigoValidado.stripe_link;
    } else {
        stripeLink = obtenerStripeDirecto(datoCurso, nivelSeleccionado);
    }

    if (!stripeLink) {
        Swal.fire({
            icon: "error",
            title: "Configuracion incompleta",
            text: "Este curso no tiene link de pago configurado.",
            confirmButtonColor: "#dc3545"
        });
        return;
    }

    const btn = document.getElementById("btnConfirmarPago");
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

    const socioFinal = usandoCodigoValido && datosCodigoValidado
        ? datosCodigoValidado.socio_nombre
        : socio;

    const studentData = {
        curso: cursoActual,
        precio: precioActual,
        nombre,
        email,
        socioComercial: socioFinal
    };

    const formData = new FormData();
    formData.append("nombre", nombre);
    formData.append("correo", email);
    formData.append("curso", cursoActual);
    formData.append("course_id", courseId);
    if (levelId) {
        formData.append("level_id", levelId);
    }
    if (nivelSeleccionado) {
        formData.append("nivel", nivelSeleccionado);
    }
    formData.append("precio", precioActual);
    formData.append("socioComercial", socioFinal);
    formData.append("metodoPago", metodoPagoSeleccionado);

    fetch("notificar_compra.php", {
        method: "POST",
        body: formData
    })
        .catch((error) => {
            console.warn("No se pudo notificar la compra:", error);
        })
        .finally(() => {
            const encodedData = btoa(JSON.stringify(studentData));
            window.location.href = `${stripeLink}?client_reference_id=${encodedData}`;
        });
}

document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".modal-overlay").forEach((modal) => {
        modal.addEventListener("click", function (event) {
            if (event.target === modal) {
                modal.classList.remove("active");
                document.body.style.overflow = "auto";
            }
        });
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            document.querySelectorAll(".modal-overlay.active").forEach((modal) => {
                modal.classList.remove("active");
            });
            document.body.style.overflow = "auto";
        }
    });

    const yearElement = document.getElementById("year");
    if (yearElement) {
        yearElement.textContent = new Date().getFullYear();
    }

    const selectSocio = document.getElementById("socioComercialSelect");
    if (selectSocio) {
        selectSocio.addEventListener("change", () => {
            actualizarPrecioPorSocio();
            comprobarCodigoSocioDisponible();
        });
    }

    cargarConfiguracionSitio();
    cargarCursosDesdeAPI();

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get("canceled") === "true") {
        Swal.fire({
            icon: "info",
            title: "Pago cancelado",
            text: "El proceso de pago fue cancelado.",
            confirmButtonColor: "#4bc712"
        });
    }
    if (urlParams.get("success") === "true") {
        Swal.fire({
            icon: "success",
            title: "Pago exitoso",
            text: "Tu inscripcion ha sido confirmada.",
            confirmButtonColor: "#4bc712"
        });
    }
});
