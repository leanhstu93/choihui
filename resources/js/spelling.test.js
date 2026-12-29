import { describe, expect, it } from 'vitest';
import { markLetters } from './spelling';

const missed = (given, answer) => markLetters(given, answer).map(({ letter, missed }) => (missed ? `[${letter}]` : letter)).join('');

describe('markLetters', () => {
    it.each([
        ['pecil', 'pencil', 'pe[n]cil'],
        ['playgroud', 'playground', 'playgrou[n]d'],
        ['sanb', 'sand', 'san[d]'],
        ['kiten', 'kitten', 'ki[t]ten'],
        ['Pencil ', 'pencil', 'pencil'],
        ['', 'ox', '[o][x]'],
        ['nghi', 'nghỉ', 'ngh[ỉ]'],
    ])('%s so với %s', (given, answer, expected) => {
        const marked = missed(given, answer);

        // Hai chữ t giống nhau: đánh dấu chữ nào cũng đúng.
        expect(given === 'kiten' ? ['ki[t]ten', 'kit[t]en'] : [expected]).toContain(marked);
    });
});
