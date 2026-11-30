import Alpine from 'alpinejs';

Alpine.data('boardVote', (vote, score, errorMessage) => ({
    vote,
    score,
    busy: false,
    failure: '',
    get formattedScore() {
        return new Intl.NumberFormat(document.documentElement.lang).format(this.score);
    },
    async cast(button) {
        if (this.busy || !button) return;
        const direction = Number(button.dataset.direction);
        const previous = { vote: this.vote, score: this.score };
        const desired = direction === this.vote ? 0 : direction;
        const form = new FormData(this.$el);
        form.set('value', desired);

        this.vote = desired;
        if (this.score !== null) this.score += desired - previous.vote;
        this.busy = true;
        this.failure = '';

        try {
            const response = await fetch(this.$el.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: form,
            });
            if (!response.ok) throw new Error();
            const result = await response.json();
            this.vote = result.value;
            this.score = result.score ?? null;
        } catch {
            this.vote = previous.vote;
            this.score = previous.score;
            this.failure = errorMessage;
        } finally {
            this.busy = false;
        }
    },
}));

Alpine.start();
