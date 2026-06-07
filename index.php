<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1120">
    <title>pokebola Gerencial</title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
    <div class="dashboard-aurora"></div>

    <main class="container-fluid px-3 px-lg-4 py-4">
        <div class="dashboard-shell">
            <header class="hero mb-4">
                <div class="hero-copy">
                    <span class="eyebrow"><i class="fa-solid fa-bolt mr-2"></i>PokeAPI + IA real + reportes</span>
                    <h1>Pokebola Gerencial</h1>
                </div>

                <div class="hero-actions">
                    <button id="refresh-btn" type="button" class="btn btn-dashboard-primary mr-2 mb-2">
                        <i class="fa-solid fa-rotate mr-2"></i>Actualizar
                    </button>
                    <button id="export-pdf-btn" type="button" class="btn btn-dashboard-warning mr-2 mb-2">
                        <i class="fa-solid fa-file-pdf mr-2"></i>PDF
                    </button>
                    <button id="export-excel-btn" type="button" class="btn btn-dashboard-success mb-2">
                        <i class="fa-solid fa-file-excel mr-2"></i>Excel
                    </button>
                </div>
            </header>

            <section class="panel p-3 p-lg-4 mb-4">
                <div class="row align-items-end filters-bar">
                    <div class="col-lg-5 mb-3 mb-lg-0">
                        <label class="filter-label" for="search-input">Buscar</label>
                        <input id="search-input" type="text" class="form-control form-control-lg" placeholder="Nombre, tipo, habilidad o rol">
                    </div>

                    <div class="col-sm-6 col-lg-2 mb-3 mb-lg-0">
                        <label class="filter-label" for="limit-select">Registros</label>
                        <select id="limit-select" class="custom-select custom-select-lg">
                            <option value="12">12</option>
                            <option value="18" selected>18</option>
                            <option value="24">24</option>
                            <option value="30">30</option>
                        </select>
                    </div>

                    <div class="col-sm-6 col-lg-3 mb-3 mb-lg-0">
                        <label class="filter-label" for="type-select">Tipo</label>
                        <select id="type-select" class="custom-select custom-select-lg">
                            <option value="all" selected>Todos los tipos</option>
                            <option value="normal">Normal</option>
                            <option value="fire">Fuego</option>
                            <option value="water">Agua</option>
                            <option value="grass">Planta</option>
                            <option value="electric">Electrico</option>
                            <option value="ice">Hielo</option>
                            <option value="fighting">Lucha</option>
                            <option value="poison">Veneno</option>
                            <option value="ground">Tierra</option>
                            <option value="flying">Volador</option>
                            <option value="psychic">Psiquico</option>
                            <option value="bug">Bicho</option>
                            <option value="rock">Roca</option>
                            <option value="ghost">Fantasma</option>
                            <option value="dragon">Dragon</option>
                            <option value="dark">Siniestro</option>
                            <option value="steel">Acero</option>
                            <option value="fairy">Hada</option>
                        </select>
                    </div>

                    <div class="col-lg-2">
                        <div id="status-banner" class="status-banner">
                            Listo para consultar PokeAPI.
                        </div>
                    </div>
                </div>
            </section>

            <section class="row">
                <div class="col-md-6 col-xl-3 mb-4">
                    <article class="metric-card">
                        <div class="metric-icon"><i class="fa-solid fa-table-cells-large"></i></div>
                        <div class="metric-label">Pokemon cargados</div>
                        <div id="metric-total" class="metric-value">0</div>
                        <div class="metric-note">Conexion directa a PokeAPI.</div>
                    </article>
                </div>

                <div class="col-md-6 col-xl-3 mb-4">
                    <article class="metric-card">
                        <div class="metric-icon"><i class="fa-solid fa-water"></i></div>
                        <div class="metric-label">Tipo dominante</div>
                        <div id="metric-type" class="metric-value">-</div>
                        <div id="metric-type-note" class="metric-note">Distribución de tipos del lote actual.</div>
                    </article>
                </div>

                <div class="col-md-6 col-xl-3 mb-4">
                    <article class="metric-card">
                        <div class="metric-icon"><i class="fa-solid fa-fire"></i></div>
                        <div class="metric-label">Más potente</div>
                        <div id="metric-strongest" class="metric-value">-</div>
                        <div id="metric-strongest-note" class="metric-note">Basado en suma total de estadísticas.</div>
                    </article>
                </div>

                <div class="col-md-6 col-xl-3 mb-4">
                    <article class="metric-card">
                        <div class="metric-icon"><i class="fa-solid fa-chart-line"></i></div>
                        <div class="metric-label">Promedio de poder</div>
                        <div id="metric-power" class="metric-value">0</div>
                        <div id="metric-power-note" class="metric-note">Velocidad media: 0.</div>
                    </article>
                </div>
            </section>

            <section class="row">
                <div class="col-xl-8 mb-4">
                    <article class="panel p-3 p-lg-4 mb-4 chart-card">
                        <div class="section-heading">
                            <div>
                                <div class="section-kicker">Vista general</div>
                                <h2>Promedio de estadísticas base</h2>
                            </div>
                            <span class="section-pill">Bar chart</span>
                        </div>
                        <canvas id="chart-stats" height="320"></canvas>
                    </article>

                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <article class="panel p-3 p-lg-4 chart-card">
                                <div class="section-heading">
                                    <div>
                                        <div class="section-kicker">Composición</div>
                                        <h2>Distribución por tipo</h2>
                                    </div>
                                    <span class="section-pill">Doughnut</span>
                                </div>
                                <canvas id="chart-types" height="300"></canvas>
                            </article>
                        </div>

                        <div class="col-lg-6 mb-4">
                            <article class="panel p-3 p-lg-4 chart-card">
                                <div class="section-heading">
                                    <div>
                                        <div class="section-kicker">Ranking</div>
                                        <h2>Top poder base</h2>
                                    </div>
                                    <span class="section-pill">Line</span>
                                </div>
                                <canvas id="chart-power" height="300"></canvas>
                            </article>
                        </div>
                    </div>

                    <article class="panel p-3 p-lg-4 mb-4 chart-card tall">
                        <div class="section-heading">
                            <div>
                                <div class="section-kicker">Comparativa</div>
                                <h2>Selección actual contra el promedio</h2>
                            </div>
                            <span class="section-pill">Radar</span>
                        </div>
                        <canvas id="chart-radar" height="360"></canvas>
                    </article>

                    <article class="panel p-3 p-lg-4">
                        <div class="section-heading mb-3">
                            <div>
                                <div class="section-kicker">Datos</div>
                                <h2>Tabla de Pokemon</h2>
                            </div>
                            <span id="table-counter" class="section-pill">0 visibles</span>
                        </div>

                        <div class="table-responsive table-container">
                            <table class="table table-darkish mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Pokémon</th>
                                        <th>Tipos</th>
                                        <th>HP</th>
                                        <th>Atk</th>
                                        <th>Def</th>
                                        <th>Vel</th>
                                        <th>Poder</th>
                                        <th>Rol IA</th>
                                        <th class="text-center">Accion</th>
                                    </tr>
                                </thead>
                                <tbody id="pokemon-table-body">
                                    <tr>
                                        <td colspan="10" class="text-center py-5 text-muted">Cargando datos...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </article>
                </div>

                <div class="col-xl-4">
                    <article class="panel p-3 p-lg-4 mb-4">
                        <div class="section-heading mb-3">
                            <div>
                                <div class="section-kicker">Selección</div>
                                <h2>Perfil destacado</h2>
                            </div>
                            <span class="section-pill">Live</span>
                        </div>
                        <div id="selected-profile" class="selected-profile">
                            <div class="empty-state">Selecciona un Pokémon para ver su perfil.</div>
                        </div>
                    </article>

                    <article class="panel p-3 p-lg-4 ai-box">
                        <div class="section-heading mb-2">
                            <div>
                                <div class="section-kicker">IA real</div>
                                <h2>Asistente inteligente</h2>
                            </div>
                            <span class="section-pill">OpenRouter</span>
                        </div>
                        <p class="section-subtitle">
                            Consulta a la POKEBOLA IA con los datos actuales del tablero.
                        </p>

                        <form id="ai-form">
                            <textarea id="ai-question" class="form-control mb-3" rows="4" placeholder="Ejemplo: ¿Cuál es el mejor para velocidad ofensiva?"></textarea>
                            <div class="d-flex flex-wrap">
                                <button id="ai-submit-btn" type="submit" class="btn btn-dashboard-primary mr-2 mb-2">
                                    <i class="fa-solid fa-sparkles mr-2"></i>Consultar IA
                                </button>
                                <button id="ai-clear-btn" type="button" class="btn btn-dashboard-secondary mb-2">
                                    Limpiar
                                </button>
                            </div>
                        </form>

                        <h3 class="ai-result-title">Resultado IA</h3>
                        <pre id="ai-output" class="ai-output mt-3" aria-live="polite">Presiona Consultar IA para generar el analisis.</pre>
                    </article>
                </div>
            </section>
        </div>
    </main>

    <div id="loading-layer" class="loading-layer" aria-live="polite" aria-busy="true">
        <div class="spinner-box">
            <div class="spinner-border" role="status" aria-hidden="true"></div>
            <div class="spinner-text mt-3">Cargando...</div>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/js/jquery-3.5.1.min.js"></script>
    <script src="assets/vendor/bootstrap/js/popper.min.js"></script>
    <script src="assets/vendor/bootstrap/js/bootstrap.min.js"></script>
    <script src="assets/vendor/chartjs/chart.js"></script>
    <script src="assets/js/charts/chart-stats.js"></script>
    <script src="assets/js/charts/chart-types.js"></script>
    <script src="assets/js/charts/chart-power.js"></script>
    <script src="assets/js/charts/chart-radar.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
