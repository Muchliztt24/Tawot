document.addEventListener('DOMContentLoaded', () => {
    const readingPage = document.querySelector('[data-reading-page]');
    const shuffleButton = document.querySelector('[data-shuffle-button]');
    const chooseCardModal = document.getElementById('chooseCardModal');
    const ritualLoader = document.getElementById('ritualLoader');
    const loadingForms = document.querySelectorAll('form[data-loading-submit]');
    const spreadBoard = document.querySelector('.spread-board');

    const buildPath = (points) => {
        if (points.length < 2) {
            return '';
        }

        return points.map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`).join(' ');
    };

    const drawEnergyLines = () => {
        if (!spreadBoard || window.innerWidth <= 991.98) {
            return;
        }

        const basePath = spreadBoard.querySelector('[data-energy-path="base"]');
        const activePath = spreadBoard.querySelector('[data-energy-path="active"]');
        const nodes = Array.from(spreadBoard.querySelectorAll('[data-node-index]'));

        if (!basePath || !activePath || nodes.length === 0) {
            return;
        }

        const boardRect = spreadBoard.getBoundingClientRect();
        const allPoints = nodes.map((node) => {
            const rect = node.getBoundingClientRect();

            return {
                x: (((rect.left + (rect.width / 2)) - boardRect.left) / boardRect.width) * 100,
                y: (((rect.top + (rect.height / 2)) - boardRect.top) / boardRect.height) * 100,
                state: node.dataset.nodeState,
            };
        });
        const activePoints = allPoints.filter((point) => point.state === 'open');

        basePath.setAttribute('d', buildPath(allPoints));
        activePath.setAttribute('d', buildPath(activePoints));
        spreadBoard.classList.toggle('has-active-energy', activePoints.length > 1);
    };

    const playRevealChime = () => {
        if (!readingPage || readingPage.dataset.revealChime !== 'true') {
            return;
        }

        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) {
            return;
        }

        const context = new AudioContextClass();
        const notes = [783.99, 1046.5, 1318.51];
        const now = context.currentTime + 0.02;

        notes.forEach((frequency, index) => {
            const oscillator = context.createOscillator();
            const gain = context.createGain();

            oscillator.type = index === 0 ? 'sine' : 'triangle';
            oscillator.frequency.setValueAtTime(frequency, now);
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(0.14 - (index * 0.025), now + 0.03 + (index * 0.02));
            gain.gain.exponentialRampToValueAtTime(0.0001, now + 1.2 + (index * 0.08));

            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start(now + (index * 0.05));
            oscillator.stop(now + 1.35 + (index * 0.08));
        });

        if (context.state === 'suspended') {
            const resumeAndPlay = () => {
                context.resume();
                window.removeEventListener('pointerdown', resumeAndPlay);
            };

            window.addEventListener('pointerdown', resumeAndPlay, { once: true });
        }
    };

    const showLoader = () => {
        if (!ritualLoader) {
            return;
        }

        ritualLoader.classList.add('active');
        ritualLoader.setAttribute('aria-hidden', 'false');
        document.body.classList.add('loader-active');
    };

    if (readingPage && shuffleButton) {
        shuffleButton.addEventListener('click', () => {
            readingPage.classList.add('is-shuffling');
        });
    }

    loadingForms.forEach((form) => {
        form.addEventListener('submit', () => {
            showLoader();
        });
    });

    if (chooseCardModal) {
        chooseCardModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) {
                return;
            }

            const deckIndexInput = chooseCardModal.querySelector('#modalDeckIndex');
            const title = chooseCardModal.querySelector('[data-modal-title]');
            const copy = chooseCardModal.querySelector('[data-modal-copy]');
            const positionLabel = trigger.getAttribute('data-position-label');
            const deckIndex = trigger.getAttribute('data-deck-index');

            if (deckIndexInput) {
                deckIndexInput.value = deckIndex ?? '';
            }

            if (title) {
                title.textContent = `Pilih kartu untuk posisi ${positionLabel}?`;
            }

            if (copy) {
                copy.textContent = `Identitas kartu ini tetap dirahasiakan sampai kamu menekan Choose. Setelah itu, kartu akan terbuka dan orientasinya diacak untuk posisi ${positionLabel}.`;
            }
        });
    }

    if (spreadBoard) {
        drawEnergyLines();
        window.addEventListener('resize', drawEnergyLines);
        window.addEventListener('load', drawEnergyLines);
    }

    playRevealChime();
});
