(function () {
  const STACK_ID = "notice-stack";

  function ensureStack() {
    let el = document.getElementById(STACK_ID);
    if (el) return el;

    el = document.createElement("div");
    el.id = STACK_ID;
    el.className = "notice-stack";
    document.body.appendChild(el);
    return el;
  }

  function normalizeType(type) {
    const t = String(type || "").toLowerCase();
    if (t === "success" || t === "error" || t === "warning" || t === "info") return t;
    return "info";
  }

  function defaultTitle(type) {
    switch (type) {
      case "success":
        return "Успешно!";
      case "error":
        return "Ошибка";
      case "warning":
        return "Внимание";
      default:
        return "Готово";
    }
  }

  function escapeText(text) {
    const div = document.createElement("div");
    div.textContent = String(text ?? "");
    return div.textContent;
  }

  function buildNotice(type, message) {
    const el = document.createElement("div");
    el.className = `notice notice--${type}`;
    el.setAttribute("role", type === "error" ? "alert" : "status");
    el.setAttribute("aria-live", type === "error" ? "assertive" : "polite");

    const dot = document.createElement("div");
    dot.className = "notice__dot";

    const body = document.createElement("div");
    body.className = "notice__body";

    const title = document.createElement("div");
    title.className = "notice__title";
    title.textContent = defaultTitle(type);

    const msg = document.createElement("div");
    msg.className = "notice__message";
    msg.textContent = message;

    body.appendChild(title);
    body.appendChild(msg);

    const close = document.createElement("button");
    close.type = "button";
    close.className = "notice__close";
    close.setAttribute("aria-label", "Close");
    close.innerHTML = "&times;";

    el.appendChild(dot);
    el.appendChild(body);
    el.appendChild(close);

    return { el, close };
  }

  function removeNotice(el) {
    el.classList.add("notice--hide");
    window.setTimeout(() => el.remove(), 200);
  }

  // Global API
  window.notify = function notify(type, message, options) {
    const t = normalizeType(type);
    const msg = escapeText(message);
    const opts = options && typeof options === "object" ? options : {};

    const stack = ensureStack();
    const { el, close } = buildNotice(t, msg);
    stack.appendChild(el);

    // Animate in
    requestAnimationFrame(() => el.classList.add("notice--show"));

    close.addEventListener("click", () => removeNotice(el));

    const timeout =
      typeof opts.timeout === "number"
        ? opts.timeout
        : t === "error"
          ? 6500
          : 3500;
    if (timeout > 0) {
      window.setTimeout(() => removeNotice(el), timeout);
    }
  };
})();

