/* Success stories module: filter auto-submit, click-to-load video player, video length check. */
document.addEventListener('alpine:init', () => {
  // Filters are a plain GET form; this only saves the extra click on "Apply".
  Alpine.data('storyFilter', () => ({
    submit() {
      this.$root.submit();
    },
  }));

  // Poster first. The video file or YouTube iframe loads only after a click.
  Alpine.data('lazyVideo', () => ({
    mode: '',
    src: '',
    get idle() { return this.mode === ''; },
    get isFile() { return this.mode === 'file'; },
    get isEmbed() { return this.mode === 'embed'; },
    play() {
      const d = this.$root.dataset;
      if (d.src) {
        this.src = d.src;
        this.mode = 'file';
      } else if (d.embed) {
        this.src = d.embed + (d.embed.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1';
        this.mode = 'embed';
      }
    },
  }));

  // The server checks type and size; length can only be read in the browser.
  Alpine.data('videoPick', () => ({
    warning: '',
    tooLong: false,
    get hasWarning() { return this.warning !== ''; },
    check() {
      const input = this.$root.querySelector('input[name="video"]');
      const file = input && input.files ? input.files[0] : null;
      const form = this.$root;
      this.warning = '';
      this.tooLong = false;
      if (!file) return;
      if (file.size > 60 * 1024 * 1024) {
        this.warning = form.dataset.msgSize || 'This file is larger than 60 MB.';
        this.tooLong = true;
        return;
      }
      const url = URL.createObjectURL(file);
      const probe = document.createElement('video');
      probe.preload = 'metadata';
      probe.onloadedmetadata = () => {
        const secs = probe.duration;
        URL.revokeObjectURL(url);
        if (!isFinite(secs)) return;
        if (secs > 75) {
          this.warning = (form.dataset.msgLong || 'Your video is :s seconds. Please keep it under 60 seconds.').replace(':s', Math.round(secs));
          this.tooLong = true;
        } else if (secs < 20) {
          this.warning = (form.dataset.msgShort || 'Your video is only :s seconds. Aim for 30 to 60 seconds.').replace(':s', Math.round(secs));
        }
      };
      probe.onerror = () => URL.revokeObjectURL(url);
      probe.src = url;
    },
  }));
});
