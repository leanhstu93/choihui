import { shrinkPhoto, toJpeg } from './photos';
import { markLetters } from './spelling';

/**
 * Khu vực của con (/be, document/11-goc-cua-con.md): luyện bài, trò chơi, đọc truyện, vẽ tranh. Đề, đáp án, sao
 * và giờ chơi đều do server giữ; ở đây chỉ hiển thị và gửi lại khi mất mạng.
 */
const RETRY_DELAYS = [1000, 2000, 4000, 8000];
const REQUEST_TIMEOUT = 15000;
const PING_INTERVAL = 15000;
const OVERTIME_SECONDS = 120;
const SOUND_KEY = 'kids-sound';
const PRAISES = ['Đúng rồi!', 'Con làm đúng rồi!', 'Chính xác!', 'Con làm cẩn thận lắm!'];

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const post = (url, body) => fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
    body: JSON.stringify(body),
    signal: AbortSignal.timeout?.(REQUEST_TIMEOUT),
});

/**
 * Gửi tới khi có trả lời. Server chấm theo số thứ tự lần trả lời nên gửi lại không bị tính hai lần.
 */
const postUntilAnswered = async (url, body, onWaiting) => {
    for (let attempt = 0; ; attempt++) {
        try {
            const response = await post(url, body);

            if (response.status < 500 && response.status !== 429) {
                return response;
            }
        } catch {}

        onWaiting();
        await wait(RETRY_DELAYS[Math.min(attempt, RETRY_DELAYS.length - 1)]);
    }
};

// Hết phiên, đổi tài khoản, hồ sơ bị xóa: tải lại để server đưa về đúng trang.
const needsReload = (response) => [401, 403, 404, 409, 419].includes(response.status);

const readSound = () => {
    try {
        return localStorage.getItem(SOUND_KEY) !== 'off';
    } catch {
        return true;
    }
};

let audio = null;

const chime = (notes) => {
    try {
        audio ??= new AudioContext();
        notes.forEach((frequency, index) => {
            const start = audio.currentTime + index * 0.12;
            const oscillator = audio.createOscillator();
            const gain = audio.createGain();
            oscillator.type = 'sine';
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0.12, start);
            gain.gain.exponentialRampToValueAtTime(0.001, start + 0.25);
            oscillator.connect(gain).connect(audio.destination);
            oscillator.start(start);
            oscillator.stop(start + 0.26);
        });
    } catch {}
};

const findVoice = (language) => window.speechSynthesis?.getVoices().find((voice) => voice.lang.toLowerCase().startsWith(language)) ?? null;

const say = (text, language = 'vi', rate = 0.85) => {
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.voice = findVoice(language);
    utterance.lang = language === 'vi' ? 'vi-VN' : 'en-US';
    utterance.rate = rate;
    window.speechSynthesis.cancel();
    window.speechSynthesis.speak(utterance);
};

// Danh sách giọng đọc của máy thường tới trễ, nên hỏi lại khi có thay đổi.
const watchVoices = (callback) => {
    callback();
    window.speechSynthesis?.addEventListener?.('voiceschanged', callback);
};

/**
 * Phần chung của mọi trò chơi: xin ván mới, gửi nhịp tính giờ, hết giờ thì dừng (K13).
 */
const timedGame = ({ startUrl, pingUrl, remaining }) => ({
    phase: 'setup',
    remaining,
    round: 0,
    moves: 0,
    busy: false,
    error: null,
    timer: null,

    init() {
        // Ẩn trang thì thôi tính giờ; server cũng chỉ cộng tối đa 15 giây cho mỗi nhịp.
        this.timer = setInterval(() => {
            if (this.phase === 'playing' && ! document.hidden) {
                this.ping();
            }
        }, PING_INTERVAL);
    },

    destroy() {
        clearInterval(this.timer);
    },

    async deal(body, onDealt) {
        if (this.busy) {
            return;
        }

        this.busy = true;
        this.error = null;

        try {
            const response = await post(startUrl, body);

            if (needsReload(response)) {
                location.reload();

                return;
            }

            const result = await response.json();

            if (response.ok) {
                onDealt(result);
                this.remaining = result.remaining;
                this.moves = 0;
                this.round++;
                this.phase = 'playing';
            } else {
                this.error = result.message;
            }
        } catch {
            this.error = 'Mạng đang chập chờn. Con bấm lại nhé.';
        } finally {
            this.busy = false;
        }
    },

    async ping() {
        try {
            const response = await post(pingUrl, {});

            if (needsReload(response)) {
                location.reload();
            } else if (response.ok) {
                this.remaining = (await response.json()).remaining;

                if (this.remaining <= -OVERTIME_SECONDS && this.phase === 'playing') {
                    this.phase = 'over';
                }
            }
        } catch {}
    },

    win() {
        this.ping();
        const { round } = this;
        setTimeout(() => {
            if (round === this.round && this.phase === 'playing') {
                this.phase = 'won';
            }
        }, 700);
    },

    ring(notes) {
        if (readSound()) {
            chime(notes);
        }
    },
});

document.addEventListener('alpine:init', () => {
    window.Alpine.data('kidPractice', ({ questions, answerUrl, name, english = false }) => ({
        questions,
        index: Math.max(0, questions.findIndex((question) => question.state !== 'done')),
        input: '',
        busy: false,
        reconnecting: false,
        error: null,
        feedback: null,
        praise: '',
        solution: '',
        finished: null,
        summary: null,
        sound: readSound(),
        canSpeak: false,
        canSpeakEnglish: false,
        english,

        init() {
            watchVoices(() => {
                this.canSpeak = findVoice('vi') !== null;
                this.canSpeakEnglish = findVoice('en') !== null;
            });
        },

        // Tiếng Anh hỏi bằng hình thì đề chỉ là một emoji, không có chữ cái nào.
        isPicture() {
            return this.english && ! /[a-z]/i.test(this.question?.prompt ?? '');
        },

        // Chỉ gồm số và dấu phép tính, như "37 + 25": chữ to và thêm "= ?".
        isSum() {
            return this.question?.kind === 'number' && /^[\d\s+−×:]+$/.test(this.question.prompt);
        },

        // Đề bằng câu chữ thì có nút đọc cho con nghe.
        canReadPrompt() {
            return this.canSpeak && ! this.english && ! this.question.story && ! this.question.clock && /\p{L}{2}/u.test(this.question.prompt) && /[?.…]$/.test(this.question.prompt) && this.question.prompt.length > 12;
        },

        promptSize() {
            if (this.isPicture()) {
                return 'text-9xl';
            }

            if (this.isSum()) {
                return `whitespace-nowrap tabular-nums ${this.question.prompt.length > 9 ? 'text-3xl sm:text-5xl' : 'text-5xl sm:text-6xl'}`;
            }

            return this.question.figure || this.question.prompt.length > 45 ? 'text-[28px] leading-snug' : 'text-4xl leading-snug';
        },

        // Đang hỏi thì đọc từ trong đề; trả lời xong thì đọc từ trong lời giải "cat = con mèo".
        englishWord() {
            return this.feedback ? this.solution.split(' = ')[0] : this.question.prompt;
        },

        get question() {
            return this.questions[this.index] ?? null;
        },

        press(digit) {
            if (! this.busy && this.input.length < 4) {
                this.input = this.input === '0' ? digit : this.input + digit;
            }
        },

        erase() {
            if (! this.busy) {
                this.input = this.input.slice(0, -1);
            }
        },

        onKey(event) {
            if (event.ctrlKey || event.metaKey || event.altKey || this.summary || ! this.question) {
                return;
            }

            if (event.key === 'Enter') {
                // Nút hoặc liên kết đang được chọn thì để trình duyệt tự bấm; phím số trên màn hình thì không.
                if (event.target.closest?.('a')) {
                    return;
                }
                event.preventDefault();
                if (event.repeat) {
                    return;
                }
                if (this.feedback) {
                    this.next();
                } else if (this.question.kind === 'number') {
                    this.submit(this.input);
                } else if (event.target.closest?.('button')) {
                    event.target.closest('button').click();
                }
            } else if (! this.feedback && this.question.kind === 'number' && /^\d$/.test(event.key)) {
                this.press(event.key);
            } else if (! this.feedback && event.key === 'Backspace') {
                event.preventDefault();
                this.erase();
            } else if (! this.feedback && this.question.kind === 'sign' && this.question.choices.includes(event.key)) {
                this.submit(event.key);
            }
        },

        async submit(answer) {
            if (this.busy || this.feedback || answer === '') {
                return;
            }

            this.busy = true;
            this.error = null;
            const question = this.question;
            const attempt = question.state === 'retry' ? 2 : 1;
            const response = await postUntilAnswered(answerUrl, { position: question.position, attempt, answer }, () => { this.reconnecting = true; });
            this.reconnecting = false;

            if (needsReload(response)) {
                location.reload();

                return;
            }

            const result = await response.json();
            this.busy = false;
            this.input = '';

            if (! response.ok) {
                this.error = result.message;

                return;
            }

            if (result.status === 'retry') {
                Object.assign(question, { state: 'retry', correct: false, hint: result.hint, dots: result.dots });
                this.play([330, 294]);

                return;
            }

            Object.assign(question, { state: 'done', correct: attempt === 1 && result.status === 'correct' });
            this.solution = result.solution;
            this.praise = PRAISES[question.position % PRAISES.length];
            this.feedback = result.status;
            this.finished = result.finished;
            this.play(result.status === 'correct' ? [523, 659, 784] : [392, 440]);
        },

        next() {
            window.speechSynthesis?.cancel();
            this.feedback = null;

            if (this.finished) {
                this.summary = this.finished;
                this.play([523, 659, 784, 1047]);

                return;
            }

            const nextIndex = this.questions.findIndex((question) => question.state !== 'done');

            if (nextIndex === -1) {
                location.reload();

                return;
            }

            this.index = nextIndex;
        },

        effort() {
            const { correct } = this.summary;

            if (correct === 10) {
                return 'Con làm rất cẩn thận, câu nào cũng đúng ngay lần đầu!';
            }

            return correct >= 7
                ? `${correct} câu đúng ngay lần đầu. Con đã rất tập trung!`
                : `Bài hôm nay khó mà ${name} vẫn làm hết. Những câu chưa đúng, mình sẽ ôn lại nhé!`;
        },

        clockAngles() {
            const [hour, minute] = (this.question?.clock ?? '12:0').split(':').map(Number);

            return { hour: (hour % 12) * 30 + minute / 2, minute: minute * 6 };
        },

        dotGroups() {
            return (this.question?.dots ?? '').split(',').filter(Boolean).map(Number);
        },

        speak(text, language = 'vi') {
            say(text, language);
        },

        play(notes) {
            if (this.sound) {
                chime(notes);
            }
        },

        toggleSound() {
            this.sound = ! this.sound;

            try {
                localStorage.setItem(SOUND_KEY, this.sound ? 'on' : 'off');
            } catch {}
        },
    }));

    // Soạn cặp: nhớ trên máy những thứ con đã bỏ vào cặp cho đúng ngày đó.
    window.Alpine.data('kidBag', (id) => ({
        packed: [],

        init() {
            try {
                const saved = JSON.parse(localStorage.getItem('kids-bag') ?? '{}');
                this.packed = saved.id === id ? saved.packed : [];
            } catch {}
        },

        toggle(index) {
            this.packed = this.packed.includes(index) ? this.packed.filter((other) => other !== index) : [...this.packed, index];

            try {
                localStorage.setItem('kids-bag', JSON.stringify({ id, packed: this.packed }));
            } catch {}
        },
    }));

    window.Alpine.data('kidMemory', ({ pairs, ...game }) => ({
        ...timedGame(game),
        mode: 'hinh',
        pairs,
        cards: [],
        open: [],

        start() {
            return this.deal({ game: 'lat_the', pairs: this.pairs, mode: this.mode }, ({ cards }) => {
                this.cards = cards.map((card) => ({ ...card, open: false, matched: false }));
                this.open = [];
            });
        },

        flip(cardIndex) {
            const card = this.cards[cardIndex];

            if (card.open || card.matched || this.open.length === 2) {
                return;
            }

            card.open = true;
            this.open.push(cardIndex);

            if (this.open.length < 2) {
                return;
            }

            this.moves++;
            const { round } = this;
            const [first, second] = this.open.map((openIndex) => this.cards[openIndex]);

            if (first.pair === second.pair) {
                first.matched = second.matched = true;
                this.open = [];
                this.ring([523, 784]);

                if (this.cards.every((other) => other.matched)) {
                    this.win();
                }

                return;
            }

            setTimeout(() => {
                if (round === this.round) {
                    first.open = second.open = false;
                    this.open = [];
                }
            }, 1100);
        },
    }));

    window.Alpine.data('kidSudoku', ({ blanks, ...game }) => ({
        ...timedGame(game),
        blanks,
        cells: [],
        given: [],
        solution: [],
        selected: null,
        message: '',

        start() {
            return this.deal({ game: 'sudoku', blanks: this.blanks }, ({ puzzle, solution }) => {
                this.cells = puzzle;
                this.given = puzzle.map((value) => value !== 0);
                this.solution = solution;
                this.selected = null;
                this.message = 'Con chọn một ô trống rồi bấm số nhé.';
            });
        },

        pick(cell) {
            if (! this.given[cell]) {
                this.selected = cell;
                this.message = '';
            }
        },

        put(value) {
            if (this.selected === null || this.phase !== 'playing') {
                this.message = 'Con chọn một ô trống trước nhé.';

                return;
            }

            this.cells[this.selected] = value;

            if (value !== 0 && this.clashes(this.selected)) {
                this.message = `Số ${value} bị trùng rồi. Con nhìn lại hàng, cột và khung nhé.`;
                this.ring([330, 294]);

                return;
            }

            this.message = '';

            if (this.cells.every((cell, index) => cell === this.solution[index])) {
                this.ring([523, 659, 784, 1047]);
                this.win();
            }
        },

        // Điền giúp ô đang chọn; chưa chọn hoặc ô đó đã đúng thì điền ô sai / trống đầu tiên.
        help() {
            const wrong = (cell) => this.cells[cell] !== this.solution[cell];
            const cell = this.selected !== null && wrong(this.selected) ? this.selected : this.cells.findIndex((value, index) => wrong(index));

            if (cell === -1) {
                return;
            }

            this.selected = cell;
            this.put(this.solution[cell]);
            this.message = `Ô này là số ${this.solution[cell]}.`;
        },

        clashes(cell) {
            const value = this.cells[cell];
            const box = (index) => Math.floor(index / 8) * 2 + Math.floor((index % 4) / 2);

            return value !== 0 && this.cells.some((other, index) => index !== cell && other === value
                && (Math.floor(index / 4) === Math.floor(cell / 4) || index % 4 === cell % 4 || box(index) === box(cell)));
        },

        cellClass(cell) {
            if (this.clashes(cell)) {
                return 'bg-rose-100 text-rose-800';
            }

            if (this.selected === cell) {
                return 'bg-amber-200 text-violet-950';
            }

            return this.given[cell] ? 'bg-violet-100 text-slate-900' : 'bg-white text-violet-800';
        },
    }));

    window.Alpine.data('kidPuzzle', ({ sizes, imageBase, ...game }) => ({
        ...timedGame(game),
        picture: 'nong_trai',
        pieces: 6,
        order: [],
        selected: null,

        start() {
            return this.deal({ game: 'ghep_hinh', pieces: this.pieces }, ({ order }) => {
                this.order = order;
                this.selected = null;
            });
        },

        grid() {
            return sizes[this.pieces];
        },

        imageUrl() {
            return `${imageBase}/${this.picture}.svg`;
        },

        pieceStyle(piece) {
            const [columns, rows] = this.grid();
            const x = (piece % columns) / (columns - 1) * 100;
            const y = Math.floor(piece / columns) / (rows - 1) * 100;

            return `background-image: url("${this.imageUrl()}"); background-size: ${columns * 100}% ${rows * 100}%; background-position: ${x}% ${y}%`;
        },

        tap(position) {
            // Mảnh đã đúng chỗ thì giữ yên.
            if (this.order[position] === position || this.phase !== 'playing') {
                return;
            }

            if (this.selected === null || this.selected === position) {
                this.selected = this.selected === position ? null : position;

                return;
            }

            const other = this.selected;
            [this.order[other], this.order[position]] = [this.order[position], this.order[other]];
            this.selected = null;
            this.moves++;

            if (this.order[position] === position || this.order[other] === other) {
                this.ring([523, 784]);
            }

            if (this.order.every((piece, index) => piece === index)) {
                this.win();
            }
        },
    }));

    window.Alpine.data('kidStory', (pages, quiz = []) => ({
        pages,
        quiz,
        // Trang truyện, rồi tới các câu đọc hiểu, cuối cùng là chọn cảm nhận.
        page: 0,
        steps: pages.length + quiz.length,
        picks: quiz.map(() => []),
        canSpeak: false,

        init() {
            watchVoices(() => { this.canSpeak = findVoice('vi') !== null; });
        },

        destroy() {
            window.speechSynthesis?.cancel();
        },

        next() {
            window.speechSynthesis?.cancel();
            this.page = Math.min(this.page + 1, this.steps);
        },

        back() {
            window.speechSynthesis?.cancel();
            this.page = Math.max(0, this.page - 1);
        },

        read() {
            say(this.question ? `${this.question.question} ${this.question.choices.join('. ')}` : this.pages[this.page][1]);
        },

        get question() {
            return this.quiz[this.page - this.pages.length] ?? null;
        },

        tried() {
            return this.picks[this.page - this.pages.length] ?? [];
        },

        solved() {
            return this.question !== null && this.tried().includes(this.question.answer);
        },

        pick(index) {
            if (! this.solved() && ! this.tried().includes(index)) {
                this.tried().push(index);
            }
        },
    }));

    // Bảng vẽ: giữ nét theo khung 1000 × 700, dạng giống DrawingStrokes ở server.
    window.Alpine.data('kidDrawing', ({ saveUrl, doneUrl, colors, widths, stamps, maxBytes }) => ({
        phase: 'draw',
        strokes: [],
        color: 0,
        width: widths[1],
        stamp: null,
        pointer: null,
        bytes: 0,
        busy: false,
        error: null,
        clearing: false,
        key: Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join(''),

        init() {
            // Lỡ tay bấm Back hay đóng trang khi chưa lưu thì trình duyệt hỏi lại.
            window.addEventListener('beforeunload', (event) => {
                if (this.strokes.length > 0 && this.phase !== 'saved') {
                    event.preventDefault();
                }
            });
        },

        useColor(index) {
            this.color = index;
            this.stamp = null;
        },

        point(event) {
            const box = this.$refs.canvas.getBoundingClientRect();
            const clamp = (value, max) => Math.max(0, Math.min(max, Math.round(value)));

            return [clamp((event.clientX - box.left) / box.width * 1000, 1000), clamp((event.clientY - box.top) / box.height * 700, 700)];
        },

        isFull() {
            // Chừa chỗ cho nét đang vẽ.
            if (this.bytes < maxBytes - 500) {
                return false;
            }

            this.error = 'Tranh đầy nét rồi. Con bấm "Xong rồi" để cất tranh nhé.';

            return true;
        },

        begin(event) {
            if (this.pointer !== null || this.isFull()) {
                return;
            }

            const point = this.point(event);
            this.clearing = false;

            if (this.stamp !== null) {
                this.strokes.push(['s', this.stamp, ...point]);
            } else {
                this.pointer = event.pointerId;
                this.$refs.canvas.setPointerCapture(event.pointerId);
                this.strokes.push([this.color, this.width, ...point]);
            }

            this.bytes += 20;
            this.drawOne(this.strokes.at(-1));
        },

        move(event) {
            if (event.pointerId !== this.pointer) {
                return;
            }

            const stroke = this.strokes.at(-1);
            const [x, y] = this.point(event);

            if (Math.hypot(x - stroke.at(-2), y - stroke.at(-1)) < 6) {
                return;
            }

            if (this.isFull()) {
                this.pointer = null;

                return;
            }

            stroke.push(x, y);
            this.bytes += 9;
            this.drawOne([stroke[0], stroke[1], ...stroke.slice(-4)]);
        },

        end(event) {
            if (event.pointerId === this.pointer) {
                this.pointer = null;
            }
        },

        drawOne(stroke) {
            const context = this.$refs.canvas.getContext('2d');

            if (stroke[0] === 's') {
                context.font = '90px sans-serif';
                context.textAlign = 'center';
                context.textBaseline = 'middle';
                context.fillStyle = '#000';
                context.fillText(stamps[stroke[1]], stroke[2], stroke[3]);

                return;
            }

            context.strokeStyle = colors[stroke[0]];
            context.lineWidth = stroke[1];
            context.lineCap = context.lineJoin = 'round';
            context.beginPath();
            context.moveTo(stroke[2], stroke[3]);

            for (let index = stroke.length > 4 ? 4 : 2; index < stroke.length; index += 2) {
                context.lineTo(stroke[index], stroke[index + 1]);
            }

            context.stroke();
        },

        redraw() {
            this.$refs.canvas.getContext('2d').clearRect(0, 0, 1000, 700);
            this.strokes.forEach((stroke) => this.drawOne(stroke));
            this.bytes = JSON.stringify(this.strokes).length;
            this.error = null;
        },

        undo() {
            this.strokes.pop();
            this.redraw();
        },

        clear() {
            if (this.clearing) {
                this.strokes = [];
                this.redraw();
            }

            this.clearing = ! this.clearing;
        },

        async save(mood) {
            if (this.busy) {
                return;
            }

            this.busy = true;
            this.error = null;
            const response = await postUntilAnswered(saveUrl, { key: this.key, mood, strokes: this.strokes }, () => { this.error = 'Đang nối lại… Con chờ một chút nhé, tranh vẫn còn đây.'; });

            if (response.ok || needsReload(response)) {
                this.phase = 'saved';
                location.assign(doneUrl);

                return;
            }

            this.busy = false;
            this.error = (await response.json()).message;
        },
    }));

    // Làm đề bố mẹ nhập (mục 13, 14): mỗi câu trả lời một lần, server chấm và giải thích ngay.
    window.Alpine.data('kidTest', ({ questions, answerUrl, language }) => ({
        questions,
        index: Math.max(0, questions.findIndex((question) => question.correct === null)),
        chosen: null,
        typed: '',
        // Xếp chữ, xếp câu: vị trí các thẻ theo thứ tự con xếp. Nối, điền từ: thẻ của từng dòng, null là còn trống.
        placed: [],
        active: 0,
        drag: null,
        result: null,
        summary: null,
        busy: false,
        reconnecting: false,
        error: null,
        voices: { vi: false, en: false },

        init() {
            this.prepare();
            watchVoices(() => { this.voices = { vi: findVoice('vi') !== null, en: findVoice('en') !== null }; });
        },

        destroy() {
            window.speechSynthesis?.cancel();
        },

        prepare() {
            this.chosen = null;
            this.typed = '';
            this.result = null;
            this.active = 0;
            this.placed = this.isMatching ? this.question.lefts.map(() => null) : [];
        },

        get question() {
            return this.questions[this.index];
        },

        get isMatching() {
            return this.question.kind === 'match' || this.question.kind === 'blanks';
        },

        get isOrdering() {
            return this.question.kind === 'letters' || this.question.kind === 'words';
        },

        // Đề tiếng Anh vẫn có câu hỏi tiếng Việt: đọc bằng giọng của chính câu đó.
        languageOf(text) {
            return /[À-ỹ]/.test(text) ? 'vi' : language;
        },

        canSpeak(text) {
            return this.voices[this.languageOf(text)];
        },

        // Câu nghe thì giấu chữ tới khi trả lời xong. Máy không có giọng đọc thì phải hiện chữ, trừ khi đã có hình
        // để con dựa vào: chữ của câu chính tả chính là đáp án.
        hidesPrompt() {
            const { listen, prompt, picture, kind } = this.question;

            return listen && kind !== 'match' && this.result === null && (this.canSpeak(prompt) || (picture !== null && kind !== 'choice'));
        },

        hiddenHint() {
            const verb = this.question.kind === 'choice' ? 'chọn' : (this.question.kind === 'type' ? 'viết' : 'xếp');

            return this.canSpeak(this.question.prompt) ? `Con bấm nghe rồi ${verb} nhé` : `Con nhìn hình rồi ${verb} nhé`;
        },

        hidesLefts() {
            return this.question.listen && this.question.kind === 'match' && this.result === null && this.question.lefts.every((left) => this.canSpeak(left));
        },

        listen(text, rate = 0.85) {
            say(text.replace(/_+/g, ' ').replace(/^[AB]: /gm, ''), this.languageOf(text), rate);
        },

        isPicture(text) {
            return ! /[\p{L}\d]/u.test(text);
        },

        isUsed(card) {
            return this.placed.includes(card);
        },

        tapCard(card) {
            if (this.result || this.busy) {
                return;
            }

            if (this.isOrdering) {
                this.placed.push(card);
            } else {
                this.fill(this.placed[this.active] === null ? this.active : Math.max(0, this.placed.indexOf(null)), card);
            }
        },

        tapSlot(slot) {
            if (this.result || this.busy) {
                return;
            }

            if (this.isOrdering) {
                this.placed.splice(slot, 1);
            } else {
                this.placed[slot] = null;
                this.active = slot;
            }
        },

        fill(slot, card) {
            this.placed[slot] = card;
            const empty = this.placed.indexOf(null);
            this.active = empty === -1 ? slot : empty;
        },

        // Kéo thẻ. Chạm nhẹ vẫn là click bình thường, nên bàn phím và trình đọc màn hình dùng được.
        grab(event, card, from = null) {
            if (this.result || this.busy || this.drag || event.button > 0) {
                return;
            }

            const start = { x: event.clientX, y: event.clientY };
            const move = (moved) => {
                if (moved.pointerId !== event.pointerId) {
                    return;
                }

                if (this.drag || Math.hypot(moved.clientX - start.x, moved.clientY - start.y) > 10) {
                    this.drag = { card, x: moved.clientX, y: moved.clientY };
                }
            };
            const finish = (ended) => {
                if (ended.pointerId !== event.pointerId) {
                    return;
                }

                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', finish);
                window.removeEventListener('pointercancel', finish);

                if (this.drag) {
                    // Thả ngay trên thẻ cũ thì trình duyệt còn bắn thêm một click: bỏ qua cú đó.
                    const swallow = (click) => { click.stopPropagation(); click.preventDefault(); };
                    window.addEventListener('click', swallow, { capture: true, once: true });
                    setTimeout(() => window.removeEventListener('click', swallow, { capture: true }), 50);

                    if (ended.type === 'pointerup') {
                        this.drop(card, from, document.elementFromPoint(ended.clientX, ended.clientY));
                    }
                }

                this.drag = null;
            };

            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', finish);
            window.addEventListener('pointercancel', finish);
        },

        drop(card, from, target) {
            const slot = target?.closest('[data-slot]');
            const to = slot ? Number(slot.dataset.slot) : null;

            if (this.isOrdering) {
                const isInside = Boolean(target?.closest('[data-line]'));

                if (from !== null) {
                    this.placed.splice(from, 1);
                }

                if (isInside) {
                    this.placed.splice(to ?? this.placed.length, 0, card);
                }

                return;
            }

            if (from !== null && to !== from) {
                this.placed[from] = to === null ? null : this.placed[to];
            }

            if (to !== null) {
                this.fill(to, card);
            } else if (from !== null) {
                this.active = from;
            }
        },

        // Câu đang xếp, đọc được như một câu: viết hoa chữ đầu, có dấu câu cuối.
        cardText(card, slot) {
            const text = this.question.options[card];

            return this.question.kind === 'words' && slot === 0 ? text.charAt(0).toUpperCase() + text.slice(1) : text;
        },

        work() {
            const cards = this.placed.map((card) => this.question.options[card]);

            return {
                type: () => this.typed.trim(),
                letters: () => cards.join(''),
                words: () => cards.join(' ') + this.question.ending,
            }[this.question.kind]?.() ?? cards.join('\n');
        },

        isComplete() {
            if (this.question.kind === 'type') {
                return this.typed.trim() !== '';
            }

            return this.isOrdering ? this.placed.length === this.question.options.length : ! this.placed.includes(null);
        },

        rightCard(slot) {
            return this.result?.answer.split('\n')[slot];
        },

        isRight(slot) {
            return this.question.options[this.placed[slot]] === this.rightCard(slot);
        },

        // Lúc sang câu mới, khung kết quả cũ còn tính lại một nhịp với result rỗng.
        verdict() {
            if (! this.result) {
                return '';
            }

            if (this.result.correct) {
                return '✅ Đúng rồi!';
            }

            const total = this.question.lefts.length;

            return this.result.score > 0 ? `💡 Con đúng ${Math.round(this.result.score * total)}/${total} chỗ, xem chỗ còn lại nhé` : '💡 Chưa đúng, con xem đáp án nhé';
        },

        letters() {
            if (! this.result) {
                return [];
            }

            // Chỉ tô chữ thiếu khi con gõ gần đúng; sai hẳn mà tô thì rối mắt.
            const { answer } = this.result;
            const marks = this.question.kind === 'type' ? markLetters(this.typed, answer) : [];
            const isClose = marks.length > 0 && marks.filter((mark) => mark.missed).length <= marks.length / 3;

            return isClose ? marks : [{ letter: this.question.kind === 'words' ? answer.charAt(0).toUpperCase() + answer.slice(1) : answer, missed: false }];
        },

        async submit(answer) {
            if (this.busy || this.result) {
                return;
            }

            this.busy = true;
            this.error = null;
            this.chosen = answer;
            const response = await postUntilAnswered(answerUrl, { index: this.index, answer }, () => { this.reconnecting = true; });
            this.reconnecting = false;

            if (needsReload(response)) {
                location.reload();

                return;
            }

            const result = await response.json();
            this.busy = false;

            if (! response.ok) {
                this.error = result.message;

                return;
            }

            this.result = result;
            this.question.correct = result.correct;

            if (readSound()) {
                chime(result.correct ? [523, 659, 784] : [392, 440]);
            }
        },

        next() {
            window.speechSynthesis?.cancel();

            if (this.result.finished) {
                this.summary = this.result.finished;

                return;
            }

            this.index++;
            this.prepare();
            window.scrollTo({ top: 0 });
        },
    }));

    // Làm bài tập: xem đề, phóng to, viết lên ảnh, chụp bài làm trên giấy (mục 12). Nét viết giữ trên máy theo
    // từng ảnh tới khi bấm cất; lúc cất thì vẽ gộp vào ảnh rồi gửi lên.
    window.Alpine.data('kidHomework', ({ uploadUrl, first }) => ({
        current: first,
        zoom: 1,
        tool: 'move',
        color: '#1d4ed8',
        ink: {},
        pointer: null,
        busy: false,
        error: null,

        init() {
            this.warn = (event) => {
                if (this.hasInk() && ! this.leaving) {
                    event.preventDefault();
                }
            };
            window.addEventListener('beforeunload', this.warn);
        },

        destroy() {
            window.removeEventListener('beforeunload', this.warn);
        },

        open(photo) {
            this.current = photo;
            this.zoom = 1;
            this.$refs.viewer?.scrollIntoView({ block: 'nearest' });
        },

        strokes() {
            return this.ink[this.current?.id]?.strokes ?? [];
        },

        hasInk() {
            return Object.values(this.ink).some(({ strokes }) => strokes.length > 0);
        },

        fit() {
            const { canvas, image } = this.$refs;
            canvas.width = image.naturalWidth;
            canvas.height = image.naturalHeight;
            this.strokes().forEach((stroke) => this.paint(canvas, stroke));
        },

        point(event) {
            const { canvas } = this.$refs;
            const box = canvas.getBoundingClientRect();

            return [(event.clientX - box.left) / box.width * canvas.width, (event.clientY - box.top) / box.height * canvas.height];
        },

        begin(event) {
            if (this.tool !== 'pen' || this.pointer !== null || this.busy) {
                return;
            }

            this.pointer = event.pointerId;
            this.$refs.canvas.setPointerCapture(event.pointerId);
            this.ink[this.current.id] ??= { photo: this.current, strokes: [] };
            this.strokes().push({ color: this.color, points: [this.point(event)] });
            this.paint(this.$refs.canvas, this.strokes().at(-1));
        },

        move(event) {
            if (event.pointerId !== this.pointer) {
                return;
            }

            const stroke = this.strokes().at(-1);
            stroke.points.push(this.point(event));
            this.paint(this.$refs.canvas, { ...stroke, points: stroke.points.slice(-2) });
        },

        end(event) {
            if (event.pointerId === this.pointer) {
                this.pointer = null;
            }
        },

        paint(canvas, { color, points }) {
            const context = canvas.getContext('2d');
            context.strokeStyle = color;
            context.lineWidth = Math.max(canvas.width, canvas.height) / 350;
            context.lineCap = context.lineJoin = 'round';
            context.beginPath();
            context.moveTo(...points[0]);
            (points.length > 1 ? points.slice(1) : points).forEach((point) => context.lineTo(...point));
            context.stroke();
        },

        undo() {
            this.strokes().pop();
            this.fit();
        },

        async send(file, replaces = null) {
            const body = new FormData();
            body.append('photo', file, 'photo.jpg');

            if (replaces !== null) {
                body.append('replaces', replaces);
            }

            const response = await fetch(uploadUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body,
                signal: AbortSignal.timeout?.(60000),
            });

            if (! response.ok) {
                throw new Error(response.status === 422 ? (await response.json()).message : '');
            }

            return response.json();
        },

        async attempt(action) {
            if (this.busy) {
                return false;
            }

            this.busy = true;
            this.error = null;

            try {
                await action();

                return true;
            } catch (exception) {
                this.error = exception.name === 'Error' && exception.message !== '' ? exception.message : 'Chưa gửi được. Con chờ một chút rồi bấm lại nhé, bài vẫn còn đây.';

                return false;
            } finally {
                this.busy = false;
                await this.$wire.$refresh();
            }
        },

        async pick(event) {
            const files = [...event.target.files];
            event.target.value = '';
            await this.attempt(async () => {
                for (const file of files) {
                    await this.send(await shrinkPhoto(file, 2000));
                }
            });
        },

        // Viết lên đề thì thành ảnh bài làm mới, viết tiếp lên ảnh bài làm thì thay ảnh đó.
        save() {
            return this.attempt(async () => {
                for (const [id, { photo, strokes }] of Object.entries(this.ink)) {
                    if (strokes.length > 0) {
                        const image = new Image();
                        image.src = photo.url;
                        await image.decode();
                        const canvas = document.createElement('canvas');
                        canvas.width = image.naturalWidth;
                        canvas.height = image.naturalHeight;
                        canvas.getContext('2d').drawImage(image, 0, 0);
                        strokes.forEach((stroke) => this.paint(canvas, stroke));
                        const saved = await this.send(await toJpeg(canvas), photo.work ? id : null);

                        if (this.current.id === id) {
                            this.current = { ...saved, work: true };
                        }
                    }

                    delete this.ink[id];
                }
            });
        },

        async finish() {
            if (this.hasInk() && ! await this.save()) {
                return;
            }

            this.leaving = true;
            this.$wire.finish();
        },
    }));
});
