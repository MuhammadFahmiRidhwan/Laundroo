// Compatibility layer for the prebuilt landing bundle shipped with the project.
// The rebuilt landing.js handles these features itself and sets the marker.
if (!window.__laundroLandingEnhanced) {
  const form = document.getElementById("chat-form");
  const input = document.getElementById("chat-input");
  const suggestions = document.getElementById("chat-suggestions");

  if (form && input) {
    const nativeFetch = window.fetch.bind(window);
    const history = [];

    window.fetch = async (resource, options = {}) => {
      const url = typeof resource === "string" ? resource : resource.url;
      if (!url.includes("/chatbot") || !options.body) {
        return nativeFetch(resource, options);
      }

      let body;
      try {
        body = JSON.parse(options.body);
      } catch {
        return nativeFetch(resource, options);
      }

      body.history = history.slice(-8);
      const response = await nativeFetch(resource, {
        ...options,
        body: JSON.stringify(body),
      });

      try {
        const result = await response.clone().json();
        if (response.ok && result.ok && result.reply) {
          history.push({ role: "user", text: body.message || "" });
          history.push({ role: "assistant", text: result.reply });
          if (history.length > 10) history.splice(0, history.length - 10);
        }
      } catch {
        // Biarkan handler chatbot utama menampilkan pesan error.
      }
      return response;
    };

    suggestions?.querySelectorAll("[data-chat-prompt]").forEach((button) => {
      button.addEventListener("click", () => {
        input.value = button.dataset.chatPrompt || "";
        form.requestSubmit();
      });
    });
  }
}
