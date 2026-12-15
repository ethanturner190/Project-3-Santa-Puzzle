const pictures = {mode1: 'Workshop', mode2: 'Village', mode3: 'Sleigh'};
function addRow(table, values) {
    let row = document.createElement('tr');
    for (let value of values) {
        let cell = document.createElement('td');
        cell.textContent = value;
        row.appendChild(cell);
    }
    table.appendChild(row);
}
async function loadScores() {
    let scores = document.getElementById('scores');
    let popularity = document.getElementById('popularity');
    let status = document.getElementById('scoreStatus');
    let performanceText = document.getElementById('performance');
    let refresh = document.getElementById('refresh');
    refresh.disabled = true;
    scores.textContent = '';
    popularity.textContent = '';
    status.textContent = 'Loading scores...';
    let start = performance.now();
    let controller = new AbortController();
    let timeout = setTimeout(function () { controller.abort(); }, 8000);
    try {
        let response = await fetch('api/scores_list.php', {signal: controller.signal, cache: 'no-store'});
        let data = await response.json();
        if (!response.ok || !data.ok) throw new Error(data.error || 'Request failed');
        for (let game of data.scores) {
            addRow(scores, [game.username, pictures[game.mode], game.size, game.difficulty, Number(game.assisted) ? 'Yes' : 'No', game.moves, game.seconds_elapsed]);
        }
        for (let mode in pictures) {
            let started = 0, completed = 0, abandoned = 0;
            for (let game of data.popularity) {
                if (game.mode === mode) {
                    started = Number(game.started);
                    completed = Number(game.completed);
                    abandoned = Number(game.abandoned);
                }
            }
            let ended = completed + abandoned;
            let rate = ended ? (100 * completed / ended).toFixed(1) + '%' : 'N/A';
            addRow(popularity, [pictures[mode], started, completed, abandoned, rate]);
        }
        status.textContent = data.scores.length ? data.scores.length + ' scores loaded.' : 'No completed games yet.';
        performanceText.textContent = 'Last request: HTTP ' + response.status + ' | Server: ' + data.server_ms + ' ms | Browser round trip: ' + Math.round(performance.now() - start) + ' ms';
    } catch (error) {
        status.textContent = error.name === 'AbortError' ? 'Request timed out. Try refreshing.' : 'Could not load scores: ' + error.message;
        performanceText.textContent = 'Failed request after ' + Math.round(performance.now() - start) + ' ms.';
    } finally {
        clearTimeout(timeout);
        refresh.disabled = false;
    }
}
document.getElementById('refresh').onclick = loadScores;
loadScores();
