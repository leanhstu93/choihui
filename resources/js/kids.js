/**
 * Khu vực của con (/be, document/11-goc-cua-con.md): luyện Toán và game lật thẻ. Đề, đáp án, sao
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

const vietnameseVoice = () => window.speechSynthesis?.getVoices().find((voice) => voice.lang.toLowerCase().startsWith('vi')) ?? null;

document.addEventListener('alpine:init', () => {
    window.Alpine.data('kidPractice', ({ questions, answerUrl, name }) => ({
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

        init() {
            const detectVoice = () => { this.canSpeak = vietnameseVoice() !== null; };
            detectVoice();
            window.speechSynthesis?.addEventListener?.('voiceschanged', detectVoice);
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

        speak(text) {
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.voice = vietnameseVoice();
            utterance.lang = 'vi-VN';
            utterance.rate = 0.85;
            window.speechSynthesis.cancel();
            window.speechSynthesis.speak(utterance);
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

    window.Alpine.data('kidMemory', ({ startUrl, pingUrl, remaining, pairs }) => ({
        phase: 'setup',
        mode: 'hinh',
        pairs,
        remaining,
        cards: [],
        open: [],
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

        async start() {
            if (this.busy) {
                return;
            }

            this.busy = true;
            this.error = null;

            try {
                const response = await post(startUrl, { pairs: this.pairs, mode: this.mode });

                if (needsReload(response)) {
                    location.reload();

                    return;
                }

                const result = await response.json();

                if (response.ok) {
                    this.cards = result.cards.map((card) => ({ ...card, open: false, matched: false }));
                    this.remaining = result.remaining;
                    this.open = [];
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
            const round = this.round;
            const [first, second] = this.open.map((openIndex) => this.cards[openIndex]);

            if (first.pair === second.pair) {
                first.matched = second.matched = true;
                this.open = [];

                if (readSound()) {
                    chime([523, 784]);
                }

                if (this.cards.every((other) => other.matched)) {
                    this.ping();
                    setTimeout(() => { this.phase = 'won'; }, 700);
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
});
