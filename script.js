const form = document.querySelector("#asesoria");
const formStatus = form.querySelector(".form-status");
const submitButton = form.querySelector('button[type="submit"]');
const formationButton = document.querySelector(".formation-cta");
const firstField = form.querySelector("input");
const defaultButtonText = submitButton.textContent;

function showFormStatus(message, type) {
  formStatus.textContent = message;
  formStatus.classList.remove("is-success", "is-error");
  formStatus.classList.add(type === "success" ? "is-success" : "is-error");
  formStatus.hidden = false;
}

async function parseResponse(response) {
  const body = await response.text();

  try {
    return JSON.parse(body);
  } catch {
    return null;
  }
}

form.addEventListener("submit", async (event) => {
  event.preventDefault();

  if (!form.checkValidity()) {
    form.reportValidity();
    return;
  }

  formStatus.hidden = true;
  submitButton.disabled = true;
  submitButton.textContent = "ENVIANDO...";
  form.setAttribute("aria-busy", "true");

  const controller = new AbortController();
  const timeout = window.setTimeout(() => controller.abort(), 25000);

  try {
    const response = await fetch(form.action, {
      method: "POST",
      body: new FormData(form),
      headers: { Accept: "application/json" },
      signal: controller.signal,
    });
    const result = await parseResponse(response);

    if (!response.ok || result?.success !== true) {
      throw new Error(result?.message || "No fue posible enviar tus datos en este momento.");
    }

    form.reset();
    showFormStatus(result.message || "¡Gracias! Recibimos tus datos correctamente.", "success");
  } catch (error) {
    const message = error.name === "AbortError"
      ? "El envío tardó demasiado. Por favor, inténtalo nuevamente."
      : error.message;
    showFormStatus(message, "error");
  } finally {
    window.clearTimeout(timeout);
    submitButton.disabled = false;
    submitButton.textContent = defaultButtonText;
    form.removeAttribute("aria-busy");
  }
});

form.addEventListener("input", () => {
  formStatus.hidden = true;
});

formationButton.addEventListener("click", () => {
  form.scrollIntoView({ behavior: "smooth", block: "center" });
  window.setTimeout(() => firstField.focus(), 450);
});
