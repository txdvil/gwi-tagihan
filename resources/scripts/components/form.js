export default (action, progress = '') => ({
  loading: false,
  current: 0,
  max: 1,
  progress: 5,
  rows: 0,
  total: 0,
  errors: {},
  message: '',

  async send() {
    if (this.loading) {
      return;
    }

    this.toggle();

    try {
      const data = new FormData(this.$el);
      const response = await this.$ajax(this.$store.app.ajax, action, data);

      if (!response || !response.success) {
        this.message = response && response.data && response.data.message ? response.data.message : 'Gagal memproses file';
        this.toggle();
        return;
      }

      this.message = '';
      const sessionId = response.data.session_id;

      if (progress) {
        while (this.current <= this.max) {
          const progressResponse = await this.$ajax(this.$store.app.ajax, progress, {session_id: sessionId});
          const data = progressResponse && progressResponse.data;
          const status = progressResponse && progressResponse.success;

          if (!status) {
            this.message = data && data.message ? data.message : 'Proses terhenti';
            break;
          }

          this.message = data.message || '';

          this.current = data.current;
          this.max = data.max;
          this.rows = data.rows;
          this.total = data.total;
          this.progress = Math.round(this.rows / this.total * 100);
          this.progress = this.progress < 5 ? 5 : this.progress;
          this.errors = data.errors;
        }

        this.current = 0;
        this.max = 1;
      }

      console.log(response);
    } catch (error) {
      console.error(error);
    }

    this.toggle();
  },

  toggle() {
    this.loading = !this.loading;
    this.$el.classList.toggle('opacity-60');
    this.$el.classList.toggle('pointer-events-none');
  },
});
