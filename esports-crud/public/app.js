const traducciones = {
    es: {
        brand: "Esports Manager",
        title_tournaments: "Gestión de Torneos",
        btn_new: "Nuevo Torneo",
        search_ph: "Buscar por nombre, organizador o sede...",
        all_games: "Todos los videojuegos",
        all_status: "Todos los estados",
        st_scheduled: "Programado",
        st_ongoing: "En Curso",
        st_finished: "Finalizado",
        col_name: "Nombre",
        col_game: "Videojuego",
        col_org: "Organizador",
        col_region: "Región",
        col_prize: "Premio (USD)",
        col_date: "Inicio",
        col_status: "Estado",
        col_actions: "Acciones",
        col_teams: "Cupo de Equipos",
        col_format: "Formato",
        col_venue: "Sede",
        no_records: "No se encontraron registros.",
        total_lbl: "Total:",
        title_join: "Partidas Programadas por Torneo (Consulta Relacional JOIN)",
        col_tournament: "Torneo",
        col_match: "# Partida",
        col_versus: "Enfrentamiento",
        col_score: "Marcador",
        col_phase: "Fase",
        modal_new_title: "Registrar Torneo",
        btn_cancel: "Cancelar",
        btn_save: "Guardar",
        del_title: "Confirmar Eliminación",
        del_msg: "¿Estás seguro de eliminar este torneo? Se borrarán también sus partidas asociadas:",
        btn_delete: "Eliminar"
    },
    en: {
        brand: "Esports Manager",
        title_tournaments: "Tournament Management",
        btn_new: "New Tournament",
        search_ph: "Search by name, organizer or venue...",
        all_games: "All video games",
        all_status: "All statuses",
        st_scheduled: "Scheduled",
        st_ongoing: "Ongoing",
        st_finished: "Finished",
        col_name: "Name",
        col_game: "Video Game",
        col_org: "Organizer",
        col_region: "Region",
        col_prize: "Prize (USD)",
        col_date: "Start Date",
        col_status: "Status",
        col_actions: "Actions",
        col_teams: "Team Slots",
        col_format: "Format",
        col_venue: "Venue",
        no_records: "No records found.",
        total_lbl: "Total:",
        title_join: "Scheduled Matches by Tournament (Relational JOIN Query)",
        col_tournament: "Tournament",
        col_match: "Match #",
        col_versus: "Matchup",
        col_score: "Score",
        col_phase: "Stage",
        modal_new_title: "Register Tournament",
        btn_cancel: "Cancel",
        btn_save: "Save",
        del_title: "Confirm Deletion",
        del_msg: "Are you sure you want to delete this tournament? Associated matches will also be removed:",
        btn_delete: "Delete"
    }
};

// Persistencia de Tema
const htmlEl = document.documentElement;
const themeIcon = document.getElementById('themeIcon');
let currentTheme = localStorage.getItem('theme') || 'light';

function applyTheme(theme) {
    htmlEl.setAttribute('data-bs-theme', theme);
    themeIcon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    localStorage.setItem('theme', theme);
}
applyTheme(currentTheme);

document.getElementById('btnTheme').addEventListener('click', () => {
    currentTheme = currentTheme === 'light' ? 'dark' : 'light';
    applyTheme(currentTheme);
});

// Persistencia de Idioma
let currentLang = localStorage.getItem('lang') || 'es';

function applyLang(lang) {
    document.querySelectorAll('[data-i18n]').forEach(el => {
        const key = el.getAttribute('data-i18n');
        if (traducciones[lang][key]) el.textContent = traducciones[lang][key];
    });
    document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
        const key = el.getAttribute('data-i18n-placeholder');
        if (traducciones[lang][key]) el.placeholder = traducciones[lang][key];
    });
    document.querySelectorAll('.alert-text').forEach(el => {
        el.textContent = el.getAttribute('data-' + lang);
    });
    document.getElementById('langLabel').textContent = lang === 'es' ? 'EN' : 'ES';
    localStorage.setItem('lang', lang);
}
applyLang(currentLang);

document.getElementById('btnLang').addEventListener('click', () => {
    currentLang = currentLang === 'es' ? 'en' : 'es';
    applyLang(currentLang);
});

// Funciones Modal CRUD
function nuevoTorneo() {
    document.getElementById('torneo_id').value = '';
    document.querySelector('#modalTorneo form').reset();
}

function editarTorneo(t) {
    document.getElementById('torneo_id').value = t.id;
    document.getElementById('nombre').value = t.nombre;
    document.getElementById('videojuego').value = t.videojuego;
    document.getElementById('organizador').value = t.organizador;
    document.getElementById('region').value = t.region;
    document.getElementById('premio_usd').value = t.premio_usd;
    document.getElementById('cupo_equipos').value = t.cupo_equipos;
    document.getElementById('formato').value = t.formato;
    document.getElementById('fecha_inicio').value = t.fecha_inicio;
    document.getElementById('estado').value = t.estado;
    document.getElementById('sede').value = t.sede;
}

function confirmarEliminar(id, nombre) {
    document.getElementById('eliminar_id').value = id;
    document.getElementById('eliminar_nombre').textContent = nombre;
}

// Validación Bootstrap cliente
(() => {
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();