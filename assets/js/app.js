(function () {
    'use strict';

    const state = {
        payload: null,
        selectedName: null,
        searchTerm: '',
        loading: false,
        aiLoading: false,
        aiResult: null,
    };

    const refs = {};
    const numberFormatter = new Intl.NumberFormat('es-ES', {
        maximumFractionDigits: 1,
        minimumFractionDigits: 0,
    });

    const statOrder = ['hp', 'attack', 'defense', 'special-attack', 'special-defense', 'speed'];

    const typeNames = {
        normal: 'Normal',
        fire: 'Fuego',
        water: 'Agua',
        grass: 'Planta',
        electric: 'Electrico',
        ice: 'Hielo',
        fighting: 'Lucha',
        poison: 'Veneno',
        ground: 'Tierra',
        flying: 'Volador',
        psychic: 'Psiquico',
        bug: 'Bicho',
        rock: 'Roca',
        ghost: 'Fantasma',
        dragon: 'Dragon',
        dark: 'Siniestro',
        steel: 'Acero',
        fairy: 'Hada',
    };

    const typeColors = {
        normal: '#b7c0d1',
        fire: '#ff8a5b',
        water: '#5ab0ff',
        grass: '#65d38c',
        electric: '#ffd84d',
        ice: '#86e0ff',
        fighting: '#ff7b7b',
        poison: '#ca78ff',
        ground: '#d9a56d',
        flying: '#89bcff',
        psychic: '#ff79c6',
        bug: '#b9df59',
        rock: '#c9a26a',
        ghost: '#7f88ff',
        dragon: '#8b79ff',
        dark: '#8f9bad',
        steel: '#b6c3d4',
        fairy: '#ffb4da',
    };

    window.getTypeColor = function getTypeColor(type) {
        return typeColors[type] || '#84b6ff';
    };

    window.getTypeDisplayName = function getTypeDisplayName(type) {
        return typeNames[type] || formatLabel(type);
    };

    window.formatPokemonName = function formatPokemonName(name) {
        return formatLabel(name);
    };

    document.addEventListener('DOMContentLoaded', boot);

    function boot() {
        cacheElements();
        bindEvents();
        loadDashboard();
    }

    function cacheElements() {
        refs.refreshBtn = document.getElementById('refresh-btn');
        refs.exportPdfBtn = document.getElementById('export-pdf-btn');
        refs.exportExcelBtn = document.getElementById('export-excel-btn');
        refs.limitSelect = document.getElementById('limit-select');
        refs.typeSelect = document.getElementById('type-select');
        refs.searchInput = document.getElementById('search-input');
        refs.statusBanner = document.getElementById('status-banner');
        refs.metricTotal = document.getElementById('metric-total');
        refs.metricType = document.getElementById('metric-type');
        refs.metricTypeNote = document.getElementById('metric-type-note');
        refs.metricStrongest = document.getElementById('metric-strongest');
        refs.metricStrongestNote = document.getElementById('metric-strongest-note');
        refs.metricPower = document.getElementById('metric-power');
        refs.metricPowerNote = document.getElementById('metric-power-note');
        refs.tableCounter = document.getElementById('table-counter');
        refs.tableBody = document.getElementById('pokemon-table-body');
        refs.selectedProfile = document.getElementById('selected-profile');
        refs.aiForm = document.getElementById('ai-form');
        refs.aiQuestion = document.getElementById('ai-question');
        refs.aiSubmitBtn = document.getElementById('ai-submit-btn');
        refs.aiClearBtn = document.getElementById('ai-clear-btn');
        refs.aiOutput = document.getElementById('ai-output');
        refs.loadingLayer = document.getElementById('loading-layer');
    }

    function bindEvents() {
        refs.refreshBtn.addEventListener('click', loadDashboard);
        refs.exportPdfBtn.addEventListener('click', exportPdf);
        refs.exportExcelBtn.addEventListener('click', exportExcel);
        refs.limitSelect.addEventListener('change', loadDashboard);
        refs.typeSelect.addEventListener('change', loadDashboard);
        refs.searchInput.addEventListener('input', handleSearch);
        refs.aiForm.addEventListener('submit', handleAiSubmit);
        refs.aiClearBtn.addEventListener('click', handleAiClear);
        refs.aiQuestion.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && event.ctrlKey) {
                event.preventDefault();
                handleAiSubmit(event);
            }
        });
        document.addEventListener('click', handleTableAction);
    }

    function setStatus(message, tone) {
        refs.statusBanner.className = 'status-banner';

        if (tone === 'success') {
            refs.statusBanner.classList.add('status-success');
        } else if (tone === 'error') {
            refs.statusBanner.classList.add('status-error');
        } else if (tone === 'warning') {
            refs.statusBanner.classList.add('status-warning');
        }

        refs.statusBanner.innerHTML = message;
    }

    function setLoading(active, message) {
        state.loading = active;

        if (refs.loadingLayer) {
            refs.loadingLayer.classList.toggle('show', active);
            const spinnerText = refs.loadingLayer.querySelector('.spinner-text');

            if (spinnerText && message) {
                spinnerText.textContent = message;
            }
        }

        refs.refreshBtn.disabled = active;
        refs.exportPdfBtn.disabled = active;
        refs.exportExcelBtn.disabled = active;
        refs.limitSelect.disabled = active;
        refs.typeSelect.disabled = active;
    }

    async function loadDashboard() {
        const limit = Math.max(6, Math.min(30, parseInt(refs.limitSelect.value, 10) || 18));
        const type = refs.typeSelect.value || 'all';
        const params = new URLSearchParams({
            limit: String(limit),
            type: type,
        });

        setLoading(true, 'Consultando PokeAPI...');
        setStatus('Consultando PokeAPI para obtener Pokémon y estadísticas...', 'warning');

        try {
            const response = await fetch(`api/pokedex.php?${params.toString()}`, {
                headers: {
                    Accept: 'application/json',
                },
                cache: 'no-store',
            });

            const data = await response.json();

            if (!response.ok || data.error) {
                throw new Error(data.error?.message || data.message || 'No fue posible consultar PokeAPI.');
            }

            state.payload = data;
            state.selectedName = data.summary?.strongest?.name || data.pokemon?.[0]?.name || null;
            state.searchTerm = refs.searchInput.value.trim();
            state.aiResult = null;

            renderDashboard();
            setStatus(`Datos actualizados desde PokeAPI. Se cargaron ${data.pokemon.length} Pokémon.`, 'success');
        } catch (error) {
            console.error(error);
            setStatus(`Error al cargar datos: ${escapeHtml(error.message)}`, 'error');
            refs.tableBody.innerHTML = '<tr><td colspan="10" class="text-center py-5 text-danger">No se pudieron cargar los datos.</td></tr>';
            refs.aiOutput.textContent = 'Error: no se pudieron cargar datos para generar el analisis.';
        } finally {
            setLoading(false);
        }
    }

    function renderDashboard() {
        if (!state.payload) {
            return;
        }

        const pokemonList = Array.isArray(state.payload.pokemon) ? state.payload.pokemon : [];
        const summary = state.payload.summary || {};
        const visiblePokemon = filterPokemonBySearch(pokemonList, state.searchTerm);
        const selectedPokemon = getSelectedPokemon(pokemonList);

        renderMetrics(summary);
        renderTable(visiblePokemon);
        renderSelectedProfile(selectedPokemon, summary);
        renderAiOutput(state.aiResult || buildAiPlaceholder(selectedPokemon));
        renderCharts(selectedPokemon, summary);
        refs.tableCounter.textContent = `${visiblePokemon.length} visibles`;
    }

    function renderMetrics(summary) {
        refs.metricTotal.textContent = numberFormatter.format(summary.total || 0);
        refs.metricType.textContent = formatLabel(summary.dominant_type || '-');
        refs.metricTypeNote.textContent = `${numberFormatter.format(summary.dominant_type_count || 0)} apariciones en el lote actual.`;
        refs.metricStrongest.textContent = summary.strongest?.display_name || '-';
        refs.metricStrongestNote.textContent = `Poder: ${numberFormatter.format(summary.strongest?.power_score || 0)} · Rol: ${summary.strongest?.role || '-'}`;
        refs.metricPower.textContent = numberFormatter.format(summary.avg_power || 0);
        refs.metricPowerNote.textContent = `Velocidad media: ${numberFormatter.format(summary.average_stats?.speed || 0)}.`;
    }

    function renderTable(pokemonList) {
        if (!pokemonList.length) {
            refs.tableBody.innerHTML = '<tr><td colspan="10" class="text-center py-5 text-muted">No hay resultados con el filtro actual.</td></tr>';
            return;
        }

        refs.tableBody.innerHTML = pokemonList.map((pokemon) => {
            const selectedClass = pokemon.name === state.selectedName ? 'selected' : '';
            const typeBadges = pokemon.types.map((type) => renderTypeBadge(type)).join(' ');
            const actionLabel = pokemon.name === state.selectedName ? 'Seleccionado' : 'Ver';
            const actionClass = pokemon.name === state.selectedName ? 'section-pill' : 'section-pill';

            return `
                <tr class="${selectedClass}" data-pokemon-name="${escapeHtml(pokemon.name)}">
                    <td>#${escapeHtml(pokemon.id)}</td>
                    <td>
                        <div class="pokemon-name">
                            <img class="pokemon-thumb" src="${escapeHtml(pokemon.image)}" alt="${escapeHtml(pokemon.display_name)}">
                            <div>
                                <div>${escapeHtml(pokemon.display_name)}</div>
                                <small class="selected-meta">#${escapeHtml(pokemon.id)} · ${escapeHtml(pokemon.role)}</small>
                            </div>
                        </div>
                    </td>
                    <td>${typeBadges}</td>
                    <td>${escapeHtml(pokemon.stats.hp)}</td>
                    <td>${escapeHtml(pokemon.stats.attack)}</td>
                    <td>${escapeHtml(pokemon.stats.defense)}</td>
                    <td>${escapeHtml(pokemon.stats.speed)}</td>
                    <td>${escapeHtml(pokemon.power_score)}</td>
                    <td><span class="section-pill">${escapeHtml(pokemon.role)}</span></td>
                    <td class="text-center">
                        <button type="button" class="${actionClass} btn-detail" data-pokemon-name="${escapeHtml(pokemon.name)}">${actionLabel}</button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function renderSelectedProfile(pokemon, summary) {
        if (!pokemon) {
            refs.selectedProfile.innerHTML = '<div class="empty-state">Selecciona un Pokémon para ver su perfil.</div>';
            return;
        }

        const primaryType = pokemon.types[0] || 'normal';
        const color = window.getTypeColor(primaryType);
        const totalStat = statOrder.reduce((total, key) => total + Number(pokemon.stats?.[key] || 0), 0);
        const statBoxes = statOrder.map((key) => {
            const value = Number(pokemon.stats?.[key] || 0);
            const width = Math.min(100, Math.max(4, Math.round((value / 255) * 100)));
            const label = getStatLabel(key);

            return `
                <div class="stat-box">
                    <span class="label">${escapeHtml(label)}</span>
                    <span class="value">${escapeHtml(value)}</span>
                    <div class="progress mt-2">
                        <div class="progress-bar" role="progressbar" style="width:${width}%; background: linear-gradient(90deg, ${color}, #84b6ff);" aria-valuenow="${value}" aria-valuemin="0" aria-valuemax="255"></div>
                    </div>
                </div>
            `;
        }).join('');

        refs.selectedProfile.innerHTML = `
            <div class="profile-card">
                <div class="profile-header">
                    <img class="profile-sprite" src="${escapeHtml(pokemon.image)}" alt="${escapeHtml(pokemon.display_name)}">
                    <div>
                        <h3 class="profile-title">${escapeHtml(pokemon.display_name)}</h3>
                        <div class="profile-id">#${escapeHtml(pokemon.id)} · Poder ${escapeHtml(pokemon.power_score)}</div>
                        <div class="profile-badges">${pokemon.types.map((type) => renderTypeBadge(type)).join(' ')}</div>
                        <div class="selected-meta mt-2">Rol IA: <strong>${escapeHtml(pokemon.role)}</strong></div>
                    </div>
                </div>

                <div class="selected-meta mt-3">
                    Habilidades: ${escapeHtml(pokemon.abilities.join(', '))}<br>
                    Mejor estadistica: <strong>${escapeHtml(getStatLabel(pokemon.best_stat.name))}</strong> con ${escapeHtml(pokemon.best_stat.value)} puntos.<br>
                    Total base: <strong>${escapeHtml(totalStat)}</strong> · Velocidad: <strong>${escapeHtml(pokemon.stats.speed)}</strong>
                </div>

                <div class="profile-stats mt-3">${statBoxes}</div>
                <div class="selected-meta mt-3">Promedio del lote: ${escapeHtml(numberFormatter.format(summary.avg_power || 0))} de poder y ${escapeHtml(numberFormatter.format(summary.average_stats?.speed || 0))} de velocidad.</div>
            </div>
        `;
    }

    function renderCharts(selectedPokemon, summary) {
        if (typeof window.renderAverageStatsChart === 'function') {
            window.renderAverageStatsChart('chart-stats', summary.average_stats || {});
        }

        if (typeof window.renderTypeDistributionChart === 'function') {
            window.renderTypeDistributionChart('chart-types', summary.type_counts || {});
        }

        if (typeof window.renderPowerChart === 'function') {
            window.renderPowerChart('chart-power', summary.power_ranking || []);
        }

        if (typeof window.renderRadarChart === 'function') {
            window.renderRadarChart('chart-radar', selectedPokemon, summary.average_stats || {});
        }
    }

    function buildAiInsight(question, selectedPokemon, pokemonList, summary) {
        if (!selectedPokemon) {
            return {
                title: 'Analisis pendiente',
                lines: ['No hay un Pokémon seleccionado todavia.'],
            };
        }

        const normalizedQuestion = normalizeText(question);
        const specificMatch = findPokemonMention(normalizedQuestion, pokemonList);
        const intent = detectIntent(normalizedQuestion);
        const target = specificMatch || choosePokemonForIntent(intent.key, pokemonList, selectedPokemon, summary, pokemonList);
        const rank = getRankingPosition(target, summary.power_ranking || pokemonList);
        const role = target.role || classifyPokemon(target.stats);
        const lines = [];

        if (normalizedQuestion) {
            lines.push(`Consulta detectada: ${intent.label}.`);
        } else {
            lines.push('Analisis automatico sobre el Pokémon seleccionado.');
        }

        if (specificMatch) {
            lines.push(`Detecte una referencia directa a <span class="ai-highlight">${escapeHtml(specificMatch.display_name)}</span>.`);
        }

        lines.push(`Recomendación principal: <span class="ai-highlight">${escapeHtml(target.display_name)}</span> como ${escapeHtml(role)}.`);

        if (intent.key === 'team') {
            const strongest = summary.strongest?.display_name || 'N/D';
            const fastest = summary.fastest?.display_name || 'N/D';
            const tank = pickTankPokemon(pokemonList, summary)?.display_name || 'N/D';
            lines.push(`Combinación sugerida: ${escapeHtml(strongest)}, ${escapeHtml(fastest)} y ${escapeHtml(tank)}.`);
        } else {
            lines.push(`Punto fuerte: ${escapeHtml(getStatLabel(target.best_stat.name))} con ${escapeHtml(target.best_stat.value)} puntos.`);
        }

        lines.push(`Poder base: ${escapeHtml(target.power_score)} · Velocidad: ${escapeHtml(target.stats.speed)}.`);
        lines.push(`Posición aproximada dentro del lote: #${escapeHtml(rank)} de ${escapeHtml(pokemonList.length)}.`);
        lines.push(`Lectura ejecutiva: su perfil encaja con una estrategia ${escapeHtml(role.toLowerCase())}.`);

        return {
            title: normalizedQuestion ? 'Respuesta IA real' : 'Análisis automático',
            lines: lines,
            highlightedName: target.display_name,
        };
    }

    function renderAiOutputLegacy(insight) {
        const lines = (insight.lines || []).map((line) => `<li>${line}</li>`).join('');

        refs.aiOutput.innerHTML = `
            <div class="ai-title">${escapeHtml(insight.title)}</div>
            <p class="mb-2">Pokémon enfocado: <strong class="ai-highlight">${escapeHtml(insight.highlightedName || 'N/D')}</strong></p>
            <ul class="mb-0">${lines}</ul>
        `;
    }

    function renderAiOutput(insight) {
        const lines = Array.isArray(insight?.lines) ? insight.lines : splitAiLines(insight?.analysis || '');
        const title = insight?.title || 'Resultado IA';
        const focused = insight?.highlightedName ? `Pokemon enfocado: ${insight.highlightedName}` : '';
        const content = [title, focused, ...lines]
            .filter(Boolean)
            .join('\n\n');

        refs.aiOutput.textContent = content || 'Presiona Consultar IA para generar el analisis.';
    }

    function buildAiPlaceholder(selectedPokemon) {
        return {
            title: 'Resultado IA',
            highlightedName: selectedPokemon?.display_name || '',
            lines: [
                'Presiona Consultar IA para generar un analisis real con OpenRouter.',
                'La respuesta se basara unicamente en los Pokemon, estadisticas y filtros cargados en este tablero.',
            ],
        };
    }

    function renderAiLoading() {
        refs.aiOutput.textContent = 'Cargando datos y generando analisis con IA...';
    }

    function setAiBusy(active) {
        state.aiLoading = active;
        refs.aiQuestion.disabled = active;
        refs.aiSubmitBtn.disabled = active;
        refs.aiClearBtn.disabled = active;
        refs.aiSubmitBtn.innerHTML = active
            ? '<i class="fa-solid fa-spinner fa-spin mr-2"></i>Analizando...'
            : '<i class="fa-solid fa-sparkles mr-2"></i>Consultar IA';
    }

    function normalizeAiResponse(data, selectedPokemon) {
        const analysis = String(data?.analysis || data?.message || '').trim();
        const lines = Array.isArray(data?.lines) && data.lines.length
            ? data.lines.map((line) => String(line).trim()).filter(Boolean)
            : splitAiLines(analysis);

        return {
            title: data?.title || 'Analisis IA real',
            highlightedName: selectedPokemon?.display_name || '',
            lines: lines.length ? lines : ['La IA no devolvio contenido de analisis.'],
            model: data?.model || '',
        };
    }

    function splitAiLines(text) {
        return String(text || '')
            .replace(/\r/g, '')
            .split('\n')
            .map((line) => line.trim())
            .filter(Boolean)
            .slice(0, 10);
    }

    function handleSearch() {
        state.searchTerm = refs.searchInput.value.trim();
        renderDashboard();
    }

    function handleTableAction(event) {
        const button = event.target.closest('[data-pokemon-name]');

        if (!button || !state.payload) {
            return;
        }

        if (!button.classList.contains('btn-detail') && !button.closest('tbody')) {
            return;
        }

        const pokemonName = button.getAttribute('data-pokemon-name');
        const pokemonList = state.payload.pokemon || [];
        const selected = pokemonList.find((pokemon) => pokemon.name === pokemonName);

        if (!selected) {
            return;
        }

        state.selectedName = selected.name;
        state.aiResult = null;
        renderDashboard();
    }

    async function handleAiSubmit(event) {
        event.preventDefault();

        if (!state.payload || state.aiLoading) {
            return;
        }

        const pokemonList = Array.isArray(state.payload.pokemon) ? state.payload.pokemon : [];
        const summary = state.payload.summary || {};
        const selectedPokemon = getSelectedPokemon(pokemonList);
        const question = refs.aiQuestion.value.trim();

        if (!selectedPokemon || !pokemonList.length) {
            renderAiOutput({
                title: 'Analisis pendiente',
                lines: ['Primero carga datos de Pokemon antes de consultar la IA.'],
            });
            return;
        }

        setAiBusy(true);
        renderAiLoading();

        try {
            const response = await fetch('api/ai_analysis.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    question: question,
                    selected_name: selectedPokemon.name,
                    selected_pokemon: selectedPokemon,
                    pokemon: pokemonList,
                    summary: summary,
                    filter: {
                        limit: parseInt(refs.limitSelect.value, 10) || 18,
                        type: refs.typeSelect.value || 'all',
                        search: refs.searchInput.value.trim(),
                    },
                }),
            });

            const rawText = await response.text();
            const data = rawText ? JSON.parse(rawText) : {};

            if (!response.ok || data.error) {
                throw new Error(data.error?.message || data.message || 'No fue posible generar el analisis con IA.');
            }

            const insight = normalizeAiResponse(data, selectedPokemon);
            state.aiResult = insight;
            renderAiOutput(insight);
            setStatus('Analisis IA generado correctamente con OpenRouter.', 'success');
        } catch (error) {
            console.error(error);
            state.aiResult = {
                title: 'Error en el analisis IA',
                highlightedName: selectedPokemon.display_name || '',
                lines: [error.message],
            };
            renderAiOutput(state.aiResult);
            setStatus(`Error en IA: ${escapeHtml(error.message)}`, 'error');
        } finally {
            setAiBusy(false);
        }
    }

    function handleAiClear() {
        refs.aiQuestion.value = '';
        state.aiResult = null;
        renderDashboard();
    }


    function getSelectedPokemon(pokemonList) {
        if (!pokemonList.length) {
            return null;
        }

        const byName = pokemonList.find((pokemon) => pokemon.name === state.selectedName);

        if (byName) {
            return byName;
        }

        if (state.payload?.summary?.strongest?.name) {
            const strongest = pokemonList.find((pokemon) => pokemon.name === state.payload.summary.strongest.name);

            if (strongest) {
                return strongest;
            }
        }

        return pokemonList[0];
    }

    function filterPokemonBySearch(pokemonList, searchTerm) {
        const normalizedSearch = normalizeText(searchTerm);

        if (!normalizedSearch) {
            return pokemonList.slice();
        }

        return pokemonList.filter((pokemon) => {
            const haystack = normalizeText([
                pokemon.name,
                pokemon.display_name,
                pokemon.role,
                pokemon.types.join(' '),
                pokemon.abilities.join(' '),
            ].join(' '));

            return haystack.includes(normalizedSearch);
        });
    }

    function renderTypeBadge(type) {
        const background = window.getTypeColor(type);
        const label = window.getTypeDisplayName(type);
        return `<span class="badge-type" style="background: ${background}22; color: #f4f7fb; border-color: ${background}55;">${escapeHtml(label)}</span>`;
    }

    function getStatLabel(key) {
        const labels = {
            hp: 'HP',
            attack: 'Ataque',
            defense: 'Defensa',
            'special-attack': 'At. Esp.',
            'special-defense': 'Def. Esp.',
            speed: 'Velocidad',
        };

        return labels[key] || formatLabel(key);
    }

    function detectIntent(question) {
        const patterns = [
            { key: 'speed', label: 'Velocidad ofensiva', tests: [/veloc/i, /rapid/i, /speed/i, /agil/i] },
            { key: 'tank', label: 'Tanque / defensa', tests: [/tanque/i, /defens/i, /resist/i, /aguante/i, /bulk/i] },
            { key: 'special', label: 'Ataque especial', tests: [/especial/i, /sp ?atk/i, /magic/i] },
            { key: 'offense', label: 'Ataque fisico', tests: [/ataque/i, /fuerte/i, /pegada/i, /ofens/i] },
            { key: 'balanced', label: 'Balance general', tests: [/balance/i, /equilibr/i, /general/i] },
            { key: 'team', label: 'Composición de equipo', tests: [/equipo/i, /team/i, /recomend/i, /suger/i, /compos/i] },
        ];

        for (const pattern of patterns) {
            if (pattern.tests.some((regex) => regex.test(question))) {
                return pattern;
            }
        }

        return { key: 'auto', label: 'Analisis automatico' };
    }

    function choosePokemonForIntent(intentKey, fallbackList, selectedPokemon, summary, pokemonList) {
        const list = Array.isArray(pokemonList) && pokemonList.length ? pokemonList : fallbackList;
        const pool = Array.isArray(list) ? list.slice() : [];

        if (!pool.length) {
            return selectedPokemon;
        }

        if (intentKey === 'auto') {
            return selectedPokemon;
        }

        if (intentKey === 'speed') {
            return pool.sort((left, right) => (right.stats.speed || 0) - (left.stats.speed || 0))[0] || selectedPokemon;
        }

        if (intentKey === 'tank') {
            return pool.sort((left, right) => scoreTank(right) - scoreTank(left))[0] || selectedPokemon;
        }

        if (intentKey === 'special') {
            return pool.sort((left, right) => (right.stats['special-attack'] || 0) - (left.stats['special-attack'] || 0))[0] || selectedPokemon;
        }

        if (intentKey === 'offense') {
            return pool.sort((left, right) => scoreOffense(right) - scoreOffense(left))[0] || selectedPokemon;
        }

        if (intentKey === 'balanced') {
            return pool.sort((left, right) => scoreBalance(left, summary) - scoreBalance(right, summary))[0] || selectedPokemon;
        }

        if (intentKey === 'team') {
            return pool.sort((left, right) => scoreOffense(right) - scoreOffense(left))[0] || selectedPokemon;
        }

        return selectedPokemon || pool[0];
    }

    function pickTankPokemon(pokemonList, summary) {
        const pool = Array.isArray(pokemonList) ? pokemonList.slice() : [];

        if (!pool.length) {
            return null;
        }

        return pool.sort((left, right) => scoreTank(right) - scoreTank(left))[0] || null;
    }

    function scoreTank(pokemon) {
        const stats = pokemon?.stats || {};
        return (Number(stats.hp || 0) * 2) + Number(stats.defense || 0) + Number(stats['special-defense'] || 0);
    }

    function scoreOffense(pokemon) {
        const stats = pokemon?.stats || {};
        return Number(stats.attack || 0) + Number(stats['special-attack'] || 0) + (Number(stats.speed || 0) * 0.5);
    }

    function scoreBalance(pokemon, summary) {
        const stats = pokemon?.stats || {};
        const averages = summary?.average_stats || {};

        return statOrder.reduce((score, key) => {
            const current = Number(stats[key] || 0);
            const average = Number(averages[key] || 0);
            return score + Math.abs(current - average);
        }, 0);
    }

    function getRankingPosition(pokemon, rankingList) {
        const ordered = (Array.isArray(rankingList) ? rankingList : []).slice().sort((left, right) => {
            const leftScore = Number(left.power_score || left.power || 0);
            const rightScore = Number(right.power_score || right.power || 0);
            return rightScore - leftScore;
        });

        const index = ordered.findIndex((item) => (item.name || '').toLowerCase() === (pokemon?.name || '').toLowerCase());
        return index >= 0 ? index + 1 : 1;
    }

    function findPokemonMention(question, pokemonList) {
        if (!question) {
            return null;
        }

        const search = normalizeText(question);

        return (pokemonList || []).find((pokemon) => {
            const name = normalizeText(pokemon.name);
            const displayName = normalizeText(pokemon.display_name);
            return search.includes(name) || search.includes(displayName);
        }) || null;
    }

    function normalizeText(value) {
        return String(value || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/gi, ' ')
            .trim()
            .toLowerCase();
    }

    function formatLabel(value) {
        return String(value || '')
            .replace(/[-_]+/g, ' ')
            .replace(/\b\w/g, (letter) => letter.toUpperCase());
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getChartImage(canvasId) {
        const canvas = document.getElementById(canvasId);

        if (!canvas) {
            return '';
        }

        const chart = typeof Chart !== 'undefined' ? Chart.getChart(canvas) : null;

        if (chart && typeof chart.toBase64Image === 'function') {
            return chart.toBase64Image('image/png', 1);
        }

        return canvas.toDataURL('image/png');
    }

    function collectExportPayload() {
        if (!state.payload) {
            return null;
        }

        const pokemonList = Array.isArray(state.payload.pokemon) ? state.payload.pokemon : [];
        const summary = state.payload.summary || {};
        const selectedPokemon = getSelectedPokemon(pokemonList);
        const aiInsight = state.aiResult || buildAiPlaceholder(selectedPokemon);

        return {
            source: 'pokeapi',
            generated_at: state.payload.generated_at || new Date().toISOString(),
            filter: {
                limit: parseInt(refs.limitSelect.value, 10) || 18,
                type: refs.typeSelect.value || 'all',
                search: refs.searchInput.value.trim(),
            },
            summary: summary,
            selected: selectedPokemon,
            ai: aiInsight,
            pokemon: pokemonList,
            charts: {
                stats: getChartImage('chart-stats'),
                types: getChartImage('chart-types'),
                power: getChartImage('chart-power'),
                radar: getChartImage('chart-radar'),
            },
        };
    }

    async function exportPdf() {
        if (!state.payload) {
            setStatus('Primero carga los datos antes de exportar a PDF.', 'warning');
            return;
        }

        const payload = collectExportPayload();
        const response = await downloadFile('reportes/generar_pdf.php', payload, 'application/pdf', 'pulso-pokedex.pdf');

        if (response) {
            setStatus('PDF generado correctamente.', 'success');
        }
    }

    async function exportExcel() {
        if (!state.payload) {
            setStatus('Primero carga los datos antes de exportar a Excel.', 'warning');
            return;
        }

        const payload = collectExportPayload();
        const response = await downloadFile('excel/exportar_excel.php', payload, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'pulso-pokedex.xlsx');

        if (response) {
            setStatus('Excel generado correctamente.', 'success');
        }
    }

    async function downloadFile(url, payload, mimeType, filename) {
        setLoading(true, 'Generando reporte...');

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: mimeType,
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                const message = await response.text();
                throw new Error(message || 'No fue posible generar el archivo.');
            }

            const blob = await response.blob();
            const objectUrl = URL.createObjectURL(blob);
            const anchor = document.createElement('a');

            anchor.href = objectUrl;
            anchor.download = filename;
            document.body.appendChild(anchor);
            anchor.click();
            anchor.remove();
            URL.revokeObjectURL(objectUrl);

            return true;
        } catch (error) {
            console.error(error);
            setStatus(`Error al generar reporte: ${escapeHtml(error.message)}`, 'error');
            return false;
        } finally {
            setLoading(false);
        }
    }
})();
