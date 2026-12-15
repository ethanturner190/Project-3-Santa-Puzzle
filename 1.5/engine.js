// A board contains numbers 1 to size*size-1 and one zero (the blank).
function solvedBoard(size) {
    let board = [];
    for (let i = 1; i < size * size; i++) {
        board.push(i);
    }
    board.push(0);
    return board;
}
function isSolved(board) {
    for (let i = 0; i < board.length - 1; i++) {
        if (board[i] !== i + 1) {
            return false;
        }
    }
    return board[board.length - 1] === 0;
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
    let board = solvedBoard(size);
    let undo = [];
    let count = 5;
    if (difficulty === 'normal') {
        count = 12;
    } else if (difficulty === 'hard') {
        count = 24;
    }
    // Larger boards need more shuffling
    if (size === 6) {
        count = count * 3;
    }
    else if (size === 8) {
        count = count * 5;
    }
    else if (size === 10) {
        count = count * 8;
    }
    for (let i = 0; i < count; i++) {
        let blank = board.indexOf(0);
        let choices = [];
        for (let j = 0; j < board.length; j++) {
            if (legalMove(board, size, j) && j !== undo[0]) {
                choices.push(j);
            }
        }
        let index = choices[Math.floor(Math.random() * choices.length)];
        slide(board, size, index);
        undo.unshift(blank);
    }
    if (isSolved(board)) {
        let blank = board.indexOf(0);
        let index = blank - 1;
        slide(board, size, index);
        undo.unshift(blank);
    }
    return {board, undo};
}
function nextDifficulty(results) {
    if (results.length < 3) return 'easy';
    let total = 0;
    for (let i = 0; i < 3; i++) {
        let game = results[i];
        total += (game.moves + game.seconds_elapsed / 5) / game.size;
        if (game.assisted) {
            total += 5;
        }
    }
    let average = total / 3;
    if (average <= 5) return 'hard';
    if (average <= 12) return 'normal';
    return 'easy';
}
if (typeof module !== 'undefined') module.exports = {solvedBoard,isSolved,legalMove,slide,shuffleBoard,nextDifficulty};
