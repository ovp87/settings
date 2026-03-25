import { ref as d } from "vue";
function D(o = {}, f = "/settings", h = null) {
  (!o || typeof o != "object" || Array.isArray(o)) && (console.warn("useSettings: initialSettings must be an object, received:", typeof o), o = {}), (typeof f != "string" || !f) && (console.warn("useSettings: endpoint must be a non-empty string, received:", typeof f), f = "/settings");
  const t = d(o), n = d({}), p = d(!1), v = d(!1), F = d(null);
  function m(e, a) {
    if (!Object.hasOwn(t.value, e)) {
      console.warn(`useSettings: unknown key "${e}" — update ignored`);
      return;
    }
    t.value = {
      ...t.value,
      [e]: {
        ...t.value[e],
        value: a
      }
    };
  }
  const y = ["file", "image"];
  function j() {
    return Object.values(t.value).some((a) => y.includes(a.type)) ? S() : O();
  }
  function b(e) {
    return (e.type === "enum" || e.type === "combobox") && e.value && typeof e.value == "object" ? e.value.value : e.value;
  }
  function O() {
    return {
      isFormData: !1,
      payload: Object.fromEntries(
        Object.entries(t.value).map(([e, a]) => [e, b(a)])
      )
    };
  }
  function S() {
    const e = new FormData(), a = {};
    return Object.entries(t.value).forEach(([l, u]) => {
      if (y.includes(u.type)) {
        const i = u.value ?? [], r = Array.isArray(i) ? i : [i], c = [], g = [];
        r.forEach((s) => {
          s && (s instanceof File ? c.push(s) : g.push(s));
        }), a[l] = g, c.forEach((s) => {
          e.append(`${l}[]`, s);
        });
      } else
        a[l] = b(u);
    }), e.append("settings", JSON.stringify(a)), {
      isFormData: !0,
      payload: e
    };
  }
  async function x(e = null) {
    var l, u, i;
    if (p.value)
      return { success: !1, message: "Save already in progress" };
    const a = e ?? h ?? (window == null ? void 0 : window.axios);
    if (!a)
      throw new Error("No HTTP client available. Pass an axios instance to useSettings() or ensure window.axios is defined.");
    p.value = !0, v.value = !1, n.value = {};
    try {
      const { isFormData: r, payload: c } = j(), g = r ? { headers: { "Content-Type": "multipart/form-data" } } : {}, s = await a.post(f, c, g);
      return s.data.settings && (t.value = s.data.settings), s.data.errors && (n.value = s.data.errors), v.value = s.data.saved ?? !1, {
        success: !!s.data.saved,
        settings: s.data.settings,
        errors: s.data.errors
      };
    } catch (r) {
      console.error("Failed to save settings:", r), v.value = !1, (l = r.response) != null && l.data && (r.response.data.settings && (t.value = r.response.data.settings), r.response.data.errors && (n.value = r.response.data.errors));
      const c = ((i = (u = r.response) == null ? void 0 : u.data) == null ? void 0 : i.message) || r.message || "Failed to save settings";
      return {
        success: !1,
        settings: t.value,
        errors: n.value,
        error: r,
        message: c
      };
    } finally {
      p.value = !1;
    }
  }
  function w(e) {
    const a = t.value[e];
    a && "default_value" in a && (m(e, a.default_value), n.value = { ...n.value, [e]: [] }, v.value = !1);
  }
  function E() {
    Object.keys(t.value).forEach(w);
  }
  return {
    // State
    settings: t,
    errors: n,
    isLoading: p,
    isSaved: v,
    layout: F,
    // Actions
    updateSetting: m,
    save: x,
    resetSetting: w,
    resetAll: E
  };
}
export {
  D as useSettings
};
