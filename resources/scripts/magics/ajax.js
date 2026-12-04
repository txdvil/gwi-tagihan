export default function (Alpine) {
  Alpine.magic('ajax', () => {
    return async (ajax, action, data = new FormData(), isJson = true) => {
      try {
        if (!(data instanceof FormData)) {
          const oldData = data;
          data = new FormData();
          Object.keys(oldData).forEach(key => {
            data.append(key, oldData[key]);
          });
        }

        data.append('action', action);

        const response = await fetch(ajax, {
          method: 'POST',
          body: data,
        });

        if (!response.ok) {
          throw new Error(`${response.status} ${response.statusText}`);
        }

        if (isJson) {
          const json = await response.json();
          return json;
        }

        return response.text();
      } catch (error) {
        console.error(error);
      }
    };
  });
}
