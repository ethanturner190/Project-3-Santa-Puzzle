// A board contains numbers 1 to size*size-1 and one zero (the blank).
function solvedBoard(size) {
    return Array.from({length: size * size}, (_, i) => (i + 1) % (size * size));
}
function isSolved(board) {
    return board.every((tile, i) => tile === (i + 1) % board.length);
}
function legalMove(board, size, index) {
    let blank = board.indexOf(0);
    if (!Number.isInteger(index) || index < 0 || index >= board.length || index === blank) return false;
    return Math.floor(index / size) === Math.floor(blank / size) || index % size === blank % size;
}
// Slide the entire line toward the blank. One click counts as one move.
function slide(board, size, index) {
    if (!legalMove(board, size, index)) return false;
    let blank = board.indexOf(0);
    let step = Math.floor(index / size) === Math.floor(blank / size) ? 1 : size;
    if (index < blank) step = -step;
    while (blank !== index) {
        board[blank] = board[blank + step];
        blank += step;
    }
    board[index] = 0;
    return true;
}
function shuffleBoard(size, difficulty) {
    let board = solvedBoard(size), undo = [];
    let count = {easy: 5, normal: 12, hard: 24}[difficulty];
    for (let i = 0; i < count; i++) {
        let blank = board.indexOf(0);
        let choices = board.map((_, j) => j).filter(j => legalMove(board, size, j) && j !== undo[0]);
        let index = choices[Math.floor(Math.random() * choices.length)];
        slide(board, size, index);
        undo.unshift(blank);
    }
    if (isSolved(board)) {
        let blank = board.indexOf(0), index = blank - 1;
        slide(board, size, index); undo.unshift(blank);
    }
    return {board, undo};
}
function nextDifficulty(results) {
    if (results.length < 3) return 'easy';
    let average = results.slice(0, 3).reduce((sum, r) => sum + (r.moves + r.seconds_elapsed / 5) / r.size + (r.assisted ? 5 : 0), 0) / 3;
    return average <= 5 ? 'hard' : average <= 12 ? 'normal' : 'easy';
}
if (typeof module !== 'undefined') module.exports = {solvedBoard,isSolved,legalMove,slide,shuffleBoard,nextDifficulty};
