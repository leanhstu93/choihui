/**
 * Đánh dấu những chữ cái của đáp án mà con viết thiếu hoặc sai: "pecil" so với "pencil" thì đánh dấu chữ n.
 * Chữ nào nằm trong dãy con chung dài nhất là con đã viết đúng.
 */
export const markLetters = (given, answer) => {
    const typed = [...given.normalize('NFC').toLowerCase().trim()];
    const letters = [...answer.normalize('NFC')];
    const wanted = letters.map((letter) => letter.toLowerCase());
    const lengths = Array.from({ length: typed.length + 1 }, () => Array(wanted.length + 1).fill(0));

    for (let i = typed.length - 1; i >= 0; i--) {
        for (let j = wanted.length - 1; j >= 0; j--) {
            lengths[i][j] = typed[i] === wanted[j] ? lengths[i + 1][j + 1] + 1 : Math.max(lengths[i + 1][j], lengths[i][j + 1]);
        }
    }

    const marks = letters.map((letter) => ({ letter, missed: true }));

    for (let i = 0, j = 0; i < typed.length && j < wanted.length;) {
        if (typed[i] === wanted[j]) {
            marks[j].missed = false;
            i++;
            j++;
        } else if (lengths[i + 1][j] >= lengths[i][j + 1]) {
            i++;
        } else {
            j++;
        }
    }

    return marks;
};
