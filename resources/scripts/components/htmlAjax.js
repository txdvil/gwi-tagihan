export default (action) => ({
  html: '',

  fetch: async function(search = '', customAction) {
    let data = {
      query: search,
    };
    const nonce = this.$refs.nonce;

    if (nonce) {
      data._wpnonce = nonce.value;
    }

    if (!customAction) {
      customAction = action;
    }

    const json = await this.$ajax(this.$store.app.ajax, customAction, data);

    this.html = json.data;
  },
});
