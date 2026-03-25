import { openBlock as t, createElementBlock as a, Fragment as T, renderList as N, toDisplayString as u, createCommentVNode as v, computed as $, ref as j, watch as V, normalizeClass as b, createElementVNode as i, createBlock as q, withDirectives as P, vModelText as K, unref as m, withCtx as F, createVNode as A, Transition as _, normalizeStyle as W, vModelDynamic as ne, withModifiers as ee, createTextVNode as ae, onErrorCaptured as oe, resolveDynamicComponent as X, renderSlot as J } from "vue";
import { Listbox as re, ListboxButton as ue, ListboxOptions as de, ListboxOption as ce, Combobox as ge, ComboboxInput as ve, ComboboxButton as ye, ComboboxOptions as me, ComboboxOption as fe } from "@headlessui/vue";
import { ChevronDownIcon as be, CheckIcon as se, XMarkIcon as ie, ChevronUpDownIcon as xe } from "@heroicons/vue/20/solid";
import { useSettings as he } from "./useSettings.js";
const ke = {
  key: 0,
  class: "mt-2 text-sm text-red-500",
  role: "alert",
  "aria-live": "polite"
}, U = {
  __name: "InputErrors",
  props: {
    errors: {
      type: Array,
      required: !0
    }
  },
  setup(e) {
    return (p, n) => Array.isArray(e.errors) && e.errors.length > 0 ? (t(), a("ul", ke, [
      (t(!0), a(T, null, N(e.errors, (f, l) => (t(), a("li", { key: l }, u(f), 1))), 128))
    ])) : v("", !0);
  }
}, G = (e, p) => {
  const n = e.__vccOpts || e;
  for (const [f, l] of p)
    n[f] = l;
  return n;
}, pe = { class: "flex grow flex-col" }, we = ["for"], $e = ["id", "for"], Ce = ["disabled", "id", "name", "aria-describedby", "checked", "aria-disabled"], Be = {
  __name: "Boolean",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = $(() => !n.disabled && n.setting.is_editable), l = p, s = j(!!n.setting.value);
    V(() => n.setting.value, (d) => s.value = !!d);
    function g(d) {
      const r = d.target;
      s.value = r.checked, l("update", {
        key: n.setting.key,
        value: s.value
      });
    }
    return (d, r) => (t(), a("div", {
      class: b([{
        "cursor-not-allowed": !f.value,
        "cursor-pointer": f.value
      }, "grid gap-y-2 sm:flex items-center justify-between"])
    }, [
      i("span", pe, [
        i("label", {
          class: b(["text-sm/6 font-medium text-gray-900", { "cursor-not-allowed pointer-events-none": !f.value, "cursor-pointer": f.value }]),
          for: e.setting.key
        }, u(e.setting.title), 11, we),
        e.setting.description ? (t(), a("label", {
          key: 0,
          id: `${e.setting.key}-description`,
          class: b([{ "cursor-not-allowed pointer-events-none": !f.value, "cursor-pointer": f.value }, "block mt-2 text-sm text-gray-500"]),
          for: e.setting.key
        }, u(e.setting.description), 11, $e)) : v("", !0)
      ]),
      i("div", {
        class: b([{
          "bg-indigo-100 cursor-not-allowed pointer-events-none": !f.value,
          "has-checked:bg-indigo-600 cursor-pointer": f.value
        }, "group relative inline-flex w-11 shrink-0 rounded-full bg-gray-200 p-0.5 inset-ring inset-ring-gray-900/5 outline-offset-2 outline-indigo-600 transition-colors duration-200 ease-in-out has-focus-visible:outline-2"]),
        role: "presentation"
      }, [
        r[0] || (r[0] = i("span", { class: "size-5 rounded-full bg-white shadow-xs ring-1 ring-gray-900/5 transition-transform duration-200 ease-in-out group-has-checked:translate-x-5" }, null, -1)),
        i("input", {
          disabled: !f.value,
          type: "checkbox",
          id: e.setting.key,
          name: e.setting.key,
          "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0,
          checked: s.value,
          onChange: g,
          class: b([
            "absolute inset-0 appearance-none focus:outline-hidden",
            f.value ? "cursor-pointer" : "cursor-not-allowed pointer-events-none"
          ]),
          "aria-disabled": !f.value
        }, null, 42, Ce)
      ], 2),
      e.setting.errors ? (t(), q(U, {
        key: 0,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ], 2));
  }
}, Ie = /* @__PURE__ */ G(Be, [["__scopeId", "data-v-906b3315"]]), Se = ["for"], je = { class: "mt-2" }, qe = ["id", "name", "placeholder", "disabled", "maxlength", "rows"], ze = {
  key: 0,
  class: "text-xs text-gray-500 mt-1"
}, Ee = ["for"], Oe = {
  __name: "TextArea",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j(n.setting.value);
    V(() => n.setting.value, (d) => s.value = d);
    function g() {
      f("update", {
        key: n.setting.key,
        value: s.value
      });
    }
    return (d, r) => {
      var x;
      return t(), a("div", {
        class: b({
          "cursor-not-allowed": !l.value,
          "cursor-pointer": l.value
        })
      }, [
        i("label", {
          for: e.setting.key,
          class: b([{
            "cursor-not-allowed": !l.value,
            "cursor-pointer": l.value
          }, "block text-sm/6 font-medium text-gray-900"])
        }, u(e.setting.title), 11, Se),
        i("div", je, [
          P(i("textarea", {
            id: e.setting.key,
            name: e.setting.key,
            "onUpdate:modelValue": r[0] || (r[0] = (c) => s.value = c),
            onInput: g,
            placeholder: e.setting.placeholder,
            disabled: !l.value,
            maxlength: e.setting.max_length || void 0,
            rows: e.setting.rows ?? 4,
            class: b(["block w-full rounded-md px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-500 placeholder:text-sm focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6 resize-y", {
              "cursor-not-allowed bg-indigo-100": !l.value,
              "cursor-pointer bg-white": l.value
            }])
          }, null, 42, qe), [
            [K, s.value]
          ]),
          e.setting.max_length ? (t(), a("div", ze, u(((x = s.value) == null ? void 0 : x.length) ?? 0) + " / " + u(e.setting.max_length) + " characters ", 1)) : v("", !0),
          e.setting.description ? (t(), a("label", {
            key: 1,
            class: b([{ "cursor-not-allowed pointer-events-none": !l.value, "cursor-pointer": l.value }, "block mt-2 text-sm text-gray-500"]),
            for: e.setting.key
          }, u(e.setting.description), 11, Ee)) : v("", !0)
        ]),
        e.setting.errors ? (t(), q(U, {
          key: 0,
          errors: e.setting.errors
        }, null, 8, ["errors"])) : v("", !0)
      ], 2);
    };
  }
}, Me = /* @__PURE__ */ G(Oe, [["__scopeId", "data-v-040bb7a3"]]), Ve = ["for"], Le = { class: "mt-2" }, Te = ["disabled", "name", "id", "maxlength", "placeholder", "aria-describedby"], Ue = {
  key: 0,
  class: "text-xs text-gray-500 mt-1"
}, Ae = ["id", "for"], De = {
  __name: "Text",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j(n.setting.value);
    V(() => n.setting.value, (d) => s.value = d);
    function g() {
      f("update", {
        key: n.setting.key,
        value: s.value
      });
    }
    return (d, r) => {
      var x;
      return t(), a("div", {
        class: b({
          "cursor-not-allowed": !l.value,
          "cursor-pointer": l.value
        })
      }, [
        i("label", {
          for: e.setting.key,
          class: b([{
            "cursor-not-allowed": !l.value,
            "cursor-pointer": l.value
          }, "block text-sm/6 font-medium text-gray-900"])
        }, u(e.setting.title), 11, Ve),
        i("div", Le, [
          P(i("input", {
            disabled: !l.value,
            type: "text",
            name: e.setting.key,
            "onUpdate:modelValue": r[0] || (r[0] = (c) => s.value = c),
            onInput: g,
            id: e.setting.key,
            maxlength: e.setting.max_length || void 0,
            class: b([{
              "bg-indigo-100": !l.value,
              "bg-white": l.value
            }, "block w-full rounded-md px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6 cursor-pointer disabled:cursor-not-allowed"]),
            placeholder: e.setting.placeholder,
            "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0
          }, null, 42, Te), [
            [K, s.value]
          ]),
          e.setting.max_length ? (t(), a("div", Ue, u(((x = s.value) == null ? void 0 : x.length) ?? 0) + " / " + u(e.setting.max_length) + " characters ", 1)) : v("", !0)
        ]),
        e.setting.description ? (t(), a("label", {
          key: 0,
          id: `${e.setting.key}-description`,
          class: b([{ "cursor-not-allowed pointer-events-none": !l.value, "cursor-pointer": l.value }, "block mt-2 text-sm text-gray-500"]),
          for: e.setting.key
        }, u(e.setting.description), 11, Ae)) : v("", !0),
        e.setting.errors ? (t(), q(U, {
          key: 1,
          errors: e.setting.errors
        }, null, 8, ["errors"])) : v("", !0)
      ], 2);
    };
  }
}, Fe = /* @__PURE__ */ G(De, [["__scopeId", "data-v-cfdd9197"]]), Ne = { class: "flex items-baseline justify-between" }, Re = ["for"], Pe = ["for"], He = { class: "relative mb-6 mt-2" }, Ze = ["disabled", "min", "max", "name", "id", "placeholder", "aria-describedby"], Ke = { class: "text-sm text-gray-500 absolute start-0 -bottom-6" }, Ge = { class: "text-sm text-gray-500 absolute end-0 -bottom-6" }, Qe = ["id", "for"], We = {
  __name: "IntRange",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j(n.setting.value);
    V(() => n.setting.value, (d) => s.value = d);
    function g() {
      const d = parseInt(s.value, 10);
      f("update", {
        key: n.setting.key,
        value: isNaN(d) ? n.setting.min ?? 0 : d
      });
    }
    return (d, r) => (t(), a("div", {
      class: b({
        "cursor-not-allowed": !l.value,
        "cursor-pointer": l.value
      })
    }, [
      i("div", Ne, [
        i("label", {
          for: e.setting.key,
          class: b([{
            "cursor-not-allowed": !l.value,
            "cursor-pointer": l.value
          }, "block text-sm/6 font-medium text-gray-900"])
        }, u(e.setting.title), 11, Re),
        i("output", {
          for: e.setting.key,
          class: "text-sm text-gray-500"
        }, u(s.value), 9, Pe)
      ]),
      i("div", He, [
        P(i("input", {
          disabled: !l.value,
          type: "range",
          min: e.setting.min,
          max: e.setting.max,
          name: e.setting.key,
          "onUpdate:modelValue": r[0] || (r[0] = (x) => s.value = x),
          onInput: g,
          id: e.setting.key,
          class: b([{
            "bg-indigo-100": !l.value,
            "bg-white": l.value
          }, "block w-full rounded-md px-3 py-1.5 text-base text-gray-900 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6 cursor-pointer disabled:cursor-not-allowed"]),
          placeholder: e.setting.placeholder,
          "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0
        }, null, 42, Ze), [
          [K, s.value]
        ]),
        i("span", Ke, u(e.setting.min_label ?? e.setting.min), 1),
        i("span", Ge, u(e.setting.max_label ?? e.setting.max), 1)
      ]),
      e.setting.description ? (t(), a("label", {
        key: 0,
        id: `${e.setting.key}-description`,
        class: b([{ "cursor-not-allowed pointer-events-none": !l.value, "cursor-pointer": l.value }, "block mt-2 text-sm text-gray-500"]),
        for: e.setting.key
      }, u(e.setting.description), 11, Qe)) : v("", !0),
      e.setting.errors ? (t(), q(U, {
        key: 1,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ], 2));
  }
}, Xe = /* @__PURE__ */ G(We, [["__scopeId", "data-v-9e1de2ab"]]), Je = { class: "flex items-baseline justify-between" }, Ye = ["for"], _e = ["for"], et = { class: "relative mb-6 mt-2" }, tt = ["disabled", "min", "max", "step", "name", "id", "placeholder", "aria-describedby"], nt = { class: "text-sm text-gray-500 absolute start-0 -bottom-6" }, st = { class: "text-sm text-gray-500 absolute end-0 -bottom-6" }, it = ["id", "for"], lt = {
  __name: "FloatRange",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j(n.setting.value);
    V(() => n.setting.value, (d) => s.value = d);
    function g() {
      const d = parseFloat(s.value);
      f("update", {
        key: n.setting.key,
        value: isNaN(d) ? n.setting.min ?? 0 : d
      });
    }
    return (d, r) => (t(), a("div", {
      class: b({
        "cursor-not-allowed": !l.value,
        "cursor-pointer": l.value
      })
    }, [
      i("div", Je, [
        i("label", {
          for: e.setting.key,
          class: b([{
            "cursor-not-allowed": !l.value,
            "cursor-pointer": l.value
          }, "block text-sm/6 font-medium text-gray-900"])
        }, u(e.setting.title), 11, Ye),
        i("output", {
          for: e.setting.key,
          class: "text-sm text-gray-500"
        }, u(s.value), 9, _e)
      ]),
      i("div", et, [
        P(i("input", {
          disabled: !l.value,
          type: "range",
          min: e.setting.min,
          max: e.setting.max,
          step: e.setting.step,
          name: e.setting.key,
          "onUpdate:modelValue": r[0] || (r[0] = (x) => s.value = x),
          onInput: g,
          id: e.setting.key,
          class: b([{
            "bg-indigo-100": !l.value,
            "bg-white": l.value
          }, "block w-full rounded-md px-3 py-1.5 text-base text-gray-900 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6 cursor-pointer disabled:cursor-not-allowed"]),
          placeholder: e.setting.placeholder,
          "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0
        }, null, 42, tt), [
          [K, s.value]
        ]),
        i("span", nt, u(e.setting.min_label ?? e.setting.min), 1),
        i("span", st, u(e.setting.max_label ?? e.setting.max), 1)
      ]),
      e.setting.description ? (t(), a("label", {
        key: 0,
        id: `${e.setting.key}-description`,
        class: b([{ "cursor-not-allowed pointer-events-none": !l.value, "cursor-pointer": l.value }, "block mt-2 text-sm text-gray-500"]),
        for: e.setting.key
      }, u(e.setting.description), 11, it)) : v("", !0),
      e.setting.errors ? (t(), q(U, {
        key: 1,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ], 2));
  }
}, at = /* @__PURE__ */ G(lt, [["__scopeId", "data-v-c43cfc21"]]), ot = ["for"], rt = {
  key: 0,
  class: "mt-2 text-sm text-gray-500"
}, ut = { class: "relative mt-2" }, dt = { class: "inline-flex divide-x divide-indigo-700 rounded-md outline-hidden" }, ct = { class: "inline-flex items-center gap-x-1.5 rounded-l-md bg-indigo-600 px-3 py-2 text-white" }, gt = { class: "text-sm font-semibold" }, vt = { class: "sr-only" }, yt = { class: "flex flex-col" }, mt = { class: "flex justify-between" }, ft = {
  __name: "Enum",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = (r) => {
      if (!n.setting.options || n.setting.options.length === 0)
        return null;
      let x = r;
      return r && typeof r == "object" && r.value && (x = r.value), n.setting.options.find((c) => c.value === x) || null;
    }, l = j(f(n.setting.value));
    V(() => n.setting.value, (r) => {
      l.value = f(r);
    }), V(() => n.setting.options, (r) => {
      if (!r || r.length === 0) {
        l.value = null;
        return;
      }
      r.some((c) => {
        var w;
        return c.value === ((w = l.value) == null ? void 0 : w.value);
      }) || (l.value = null);
    });
    const s = $(() => !n.disabled && n.setting.is_editable), g = p;
    function d(r) {
      let x = n.setting.options.filter((c) => c.value === r);
      !x || x.length === 0 || (l.value = x[0], g("update", {
        key: n.setting.key,
        value: l.value.value
      }));
    }
    return (r, x) => {
      var c;
      return t(), a("div", null, [
        i("label", {
          class: b(["text-sm/6 font-medium text-gray-900", { "cursor-not-allowed pointer-events-none": !s.value, "cursor-pointer": s.value }]),
          for: e.setting.key
        }, u(e.setting.title), 11, ot),
        !e.setting.options || e.setting.options.length === 0 ? (t(), a("div", rt, " No options available ")) : (t(), q(m(re), {
          key: 1,
          modelValue: (c = l.value) == null ? void 0 : c.value,
          "onUpdate:modelValue": d,
          disabled: !s.value
        }, {
          default: F(() => {
            var w;
            return [
              i("div", ut, [
                i("div", dt, [
                  i("div", ct, [
                    i("p", gt, u(((w = l.value) == null ? void 0 : w.title) || "Select..."), 1)
                  ]),
                  A(m(ue), { class: "group inline-flex items-center rounded-l-none rounded-r-md bg-indigo-600 p-2 hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-indigo-400" }, {
                    default: F(() => [
                      i("span", vt, "change " + u(e.setting.title), 1),
                      A(m(be), {
                        class: "group-disabled:cursor-not-allowed size-5 cursor-pointer text-white forced-colors:text-[Highlight]",
                        "aria-hidden": "true"
                      })
                    ]),
                    _: 1
                  })
                ]),
                A(_, {
                  "leave-active-class": "transition ease-in duration-100",
                  "leave-from-class": "",
                  "leave-to-class": "opacity-0"
                }, {
                  default: F(() => [
                    A(m(de), { class: "absolute left-0 z-10 mt-2 w-72 origin-top-right divide-y divide-gray-200 overflow-hidden rounded-md bg-white shadow-lg outline-1 outline-black/5" }, {
                      default: F(() => [
                        (t(!0), a(T, null, N(e.setting.options, (C) => (t(), q(m(ce), {
                          as: "template",
                          key: C.value,
                          value: C.value
                        }, {
                          default: F(({ active: I, selected: B }) => [
                            i("li", {
                              class: b([I ? "bg-indigo-600 text-white" : "text-gray-900", "cursor-pointer p-4 text-sm select-none"])
                            }, [
                              i("div", yt, [
                                i("div", mt, [
                                  i("p", {
                                    class: b(B ? "font-semibold" : "font-normal")
                                  }, u(C.title), 3),
                                  B ? (t(), a("span", {
                                    key: 0,
                                    class: b(I ? "text-white" : "text-indigo-600")
                                  }, [
                                    A(m(se), {
                                      class: "size-5",
                                      "aria-hidden": "true"
                                    })
                                  ], 2)) : v("", !0)
                                ]),
                                i("p", {
                                  class: b([I ? "text-indigo-200" : "text-gray-500", "mt-2"])
                                }, u(C.description), 3)
                              ])
                            ], 2)
                          ]),
                          _: 2
                        }, 1032, ["value"]))), 128))
                      ]),
                      _: 1
                    })
                  ]),
                  _: 1
                })
              ])
            ];
          }),
          _: 1
        }, 8, ["modelValue", "disabled"])),
        e.setting.errors ? (t(), q(U, {
          key: 2,
          errors: e.setting.errors
        }, null, 8, ["errors"])) : v("", !0)
      ]);
    };
  }
}, bt = ["data-setting"], xt = ["for"], ht = { class: "mt-2 space-y-2" }, kt = ["disabled", "id", "name", "multiple", "accept"], pt = {
  key: 0,
  class: "space-y-1"
}, wt = { class: "file-list list-disc pl-5 space-y-1" }, $t = { class: "flex items-center gap-2" }, Ct = ["href"], Bt = { key: 1 }, It = ["onClick"], St = {
  key: 0,
  class: "mt-1 pl-3 space-y-0.5"
}, jt = ["href"], qt = {
  key: 1,
  class: "text-sm text-amber-600"
}, zt = {
  key: 3,
  class: "text-sm text-gray-500"
}, Et = {
  __name: "File",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j(n.setting.value ?? []), g = j("");
    V(() => n.setting.value, (c) => s.value = c ?? []);
    function d(c) {
      const w = c.target, C = Array.from(w.files ?? []), I = n.setting.max_files ?? 1, B = n.setting.accept ?? [], L = n.setting.max_size ?? 10 * 1024 * 1024;
      g.value = "";
      const E = C.filter((o) => {
        const k = !B.length || B.includes(o.type), z = o.size <= L;
        return k || (g.value += `File "${o.name}" has invalid type. `), z || (g.value += `File "${o.name}" is too large (${x(o.size)}). Max: ${x(L)}. `), k && z;
      }), M = C.length - E.length;
      if (M > 0 && !g.value && (g.value = `${M} file(s) rejected. Allowed types: ${B.join(", ")}`), s.value.length + E.length > I) {
        const o = I - s.value.length;
        if (o <= 0) {
          g.value = `Maximum ${I} file(s) allowed. Please remove existing file(s) before adding new ones.`, c.target.value = "";
          return;
        } else {
          g.value = `Can only add ${o} more file(s). Maximum ${I} file(s) allowed. Please remove existing file(s) first if you want to upload different files.`, c.target.value = "";
          return;
        }
      }
      const h = [...s.value, ...E];
      f("update", { key: n.setting.key, value: h });
    }
    function r(c) {
      const w = [...s.value];
      w.splice(c, 1), g.value = "", f("update", { key: n.setting.key, value: w });
    }
    function x(c) {
      return c < 1024 ? `${c}B` : c < 1024 * 1024 ? `${(c / 1024).toFixed(1)}KB` : `${(c / (1024 * 1024)).toFixed(1)}MB`;
    }
    return (c, w) => {
      var C, I;
      return t(), a("div", {
        class: b({ "cursor-not-allowed": !l.value, "cursor-pointer": l.value }),
        "data-setting": e.setting.key
      }, [
        i("label", {
          for: e.setting.key,
          class: b(["block text-sm/6 font-medium text-gray-900", { "cursor-not-allowed": !l.value, "cursor-pointer": l.value }])
        }, u(e.setting.title), 11, xt),
        i("div", ht, [
          i("input", {
            disabled: !l.value,
            type: "file",
            id: e.setting.key,
            name: e.setting.key,
            multiple: (e.setting.max_files ?? 1) > 1,
            accept: ((C = e.setting.accept) == null ? void 0 : C.join(",")) || void 0,
            onChange: d,
            class: "block w-full rounded-md px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6 cursor-pointer disabled:cursor-not-allowed"
          }, null, 40, kt),
          (I = s.value) != null && I.length ? (t(), a("div", pt, [
            w[1] || (w[1] = i("div", { class: "text-xs text-gray-500" }, "Current:", -1)),
            i("ul", wt, [
              (t(!0), a(T, null, N(s.value, (B, L) => (t(), a("li", {
                key: B.path ?? B.name ?? L,
                class: "text-sm"
              }, [
                i("div", $t, [
                  B.url ? (t(), a("a", {
                    key: 0,
                    href: B.url,
                    target: "_blank",
                    rel: "noopener",
                    class: "text-indigo-600 hover:underline"
                  }, u(B.original_name || B.name || B.path), 9, Ct)) : (t(), a("span", Bt, u(B.original_name || B.name || B.path), 1)),
                  l.value ? (t(), a("button", {
                    key: 2,
                    type: "button",
                    onClick: (E) => r(L),
                    "aria-label": "Remove",
                    class: "text-xs cursor-pointer text-red-600 hover:underline"
                  }, [...w[0] || (w[0] = [
                    i("svg", {
                      xmlns: "http://www.w3.org/2000/svg",
                      fill: "none",
                      viewBox: "0 0 24 24",
                      "stroke-width": "1.5",
                      stroke: "currentColor",
                      class: "size-3"
                    }, [
                      i("path", {
                        "stroke-linecap": "round",
                        "stroke-linejoin": "round",
                        d: "m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"
                      })
                    ], -1)
                  ])], 8, It)) : v("", !0)
                ]),
                B.urls && Object.keys(B.urls).length ? (t(), a("ul", St, [
                  (t(!0), a(T, null, N(B.urls, (E, M) => (t(), a("li", { key: M }, [
                    i("a", {
                      href: E,
                      target: "_blank",
                      rel: "noopener",
                      class: "text-xs text-indigo-500 hover:underline"
                    }, u(M), 9, jt)
                  ]))), 128))
                ])) : v("", !0)
              ]))), 128))
            ])
          ])) : v("", !0),
          g.value ? (t(), a("div", qt, u(g.value), 1)) : v("", !0),
          e.setting.errors ? (t(), q(U, {
            key: 2,
            errors: e.setting.errors
          }, null, 8, ["errors"])) : v("", !0),
          e.setting.description ? (t(), a("p", zt, u(e.setting.description), 1)) : v("", !0)
        ])
      ], 10, bt);
    };
  }
}, Ot = /* @__PURE__ */ G(Et, [["__scopeId", "data-v-f35232c5"]]), Mt = ["for"], Vt = { class: "mt-2" }, Lt = {
  key: 0,
  class: "flex items-center gap-3"
}, Tt = { class: "flex flex-wrap gap-2" }, Ut = ["onClick", "disabled", "aria-label", "aria-pressed"], At = {
  key: 1,
  class: "flex items-center gap-3"
}, Dt = ["for"], Ft = ["id", "value", "disabled"], Nt = ["id", "value", "disabled", "maxlength", "placeholder", "aria-describedby"], Rt = {
  key: 2,
  class: "mt-2 flex items-center gap-3"
}, Pt = ["value", "disabled"], Ht = { class: "text-xs font-mono text-gray-500 w-10" }, Zt = ["id"], Kt = {
  __name: "Color",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = $(() => !!n.setting.allow_alpha), g = j(r(n.setting.value)), d = j(x(n.setting.value));
    V(() => n.setting.value, (o) => {
      g.value = r(o), d.value = x(o);
    });
    function r(o) {
      return !o || typeof o != "string" ? "#000000" : o.slice(0, 7).padEnd(7, "0");
    }
    function x(o) {
      if (!o || typeof o != "string" || o.length < 9) return 100;
      const k = o.slice(7, 9);
      return Math.round(parseInt(k, 16) / 255 * 100);
    }
    const c = $(() => {
      if (s.value) {
        const o = Math.round(d.value / 100 * 255).toString(16).padStart(2, "0");
        return g.value + o;
      }
      return g.value;
    }), w = $(() => s.value && d.value < 100 ? {
      background: `linear-gradient(${c.value}, ${c.value}), repeating-conic-gradient(#d4d4d4 0% 25%, white 0% 50%) 0 0 / 10px 10px`
    } : { backgroundColor: c.value }), C = $(() => {
      const o = g.value;
      return {
        background: `linear-gradient(to right, ${o}00, ${o}), repeating-conic-gradient(#d4d4d4 0% 25%, white 0% 50%) 0 0 / 8px 8px`
      };
    });
    function I() {
      f("update", { key: n.setting.key, value: c.value });
    }
    function B(o) {
      g.value = o.target.value, I();
    }
    function L(o) {
      const k = o.target.value;
      k.length >= 7 && (g.value = k.slice(0, 7)), s.value && k.length === 9 && (d.value = Math.round(parseInt(k.slice(7, 9), 16) / 255 * 100)), f("update", { key: n.setting.key, value: k });
    }
    function E(o) {
      d.value = parseInt(o.target.value), I();
    }
    const M = $(() => n.setting.palette ?? []), y = $(() => M.value.length > 0);
    function h(o) {
      l.value && (g.value = r(o), d.value = x(o), I());
    }
    return (o, k) => (t(), a("div", null, [
      i("label", {
        for: e.setting.key,
        class: b(["block text-sm/6 font-medium text-gray-900", { "cursor-not-allowed": !l.value }])
      }, u(e.setting.title), 11, Mt),
      i("div", Vt, [
        y.value ? (t(), a("div", Lt, [
          i("span", {
            class: "size-10 shrink-0 rounded-lg border border-gray-300",
            style: W(w.value),
            "aria-hidden": "true"
          }, null, 4),
          i("div", Tt, [
            (t(!0), a(T, null, N(M.value, (z) => {
              var H, Z;
              return t(), a("button", {
                key: z,
                type: "button",
                onClick: (Y) => h(z),
                disabled: !l.value,
                class: b(["size-8 rounded-full border-2 transition-all cursor-pointer disabled:cursor-not-allowed disabled:opacity-50", ((H = g.value) == null ? void 0 : H.toLowerCase()) === z.toLowerCase() ? "border-indigo-600 ring-2 ring-indigo-600 ring-offset-2" : "border-gray-200 hover:border-gray-400"]),
                style: W({ backgroundColor: z }),
                "aria-label": `Select color ${z}`,
                "aria-pressed": ((Z = g.value) == null ? void 0 : Z.toLowerCase()) === z.toLowerCase()
              }, null, 14, Ut);
            }), 128))
          ])
        ])) : (t(), a("div", At, [
          i("label", {
            for: `${e.setting.key}-picker`,
            class: b(["relative size-10 shrink-0 overflow-hidden rounded-lg border border-gray-300 cursor-pointer", { "cursor-not-allowed opacity-50": !l.value }])
          }, [
            i("input", {
              id: `${e.setting.key}-picker`,
              type: "color",
              value: g.value,
              onInput: B,
              disabled: !l.value,
              class: "absolute inset-0 size-full cursor-pointer border-0 p-0 opacity-0"
            }, null, 40, Ft),
            i("span", {
              class: "block size-full",
              style: W(w.value)
            }, null, 4)
          ], 10, Dt),
          i("input", {
            id: e.setting.key,
            type: "text",
            value: c.value,
            onInput: L,
            disabled: !l.value,
            maxlength: s.value ? 9 : 7,
            class: "block w-32 rounded-md px-3 py-1.5 font-mono text-sm text-gray-900 uppercase outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 disabled:bg-indigo-100 disabled:cursor-not-allowed",
            placeholder: s.value ? "#rrggbbaa" : "#rrggbb",
            "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0
          }, null, 40, Nt)
        ])),
        s.value ? (t(), a("div", Rt, [
          i("div", {
            class: "relative h-3 w-40 overflow-hidden rounded-full border border-gray-200",
            style: W(C.value)
          }, [
            i("input", {
              type: "range",
              min: "0",
              max: "100",
              value: d.value,
              onInput: E,
              disabled: !l.value,
              class: "oulaa-opacity-slider absolute inset-0 h-full w-full cursor-pointer appearance-none bg-transparent disabled:cursor-not-allowed"
            }, null, 40, Pt)
          ], 4),
          i("span", Ht, u(d.value) + "%", 1)
        ])) : v("", !0)
      ]),
      e.setting.description ? (t(), a("p", {
        key: 0,
        id: `${e.setting.key}-description`,
        class: "mt-2 text-sm text-gray-500"
      }, u(e.setting.description), 9, Zt)) : v("", !0),
      e.setting.errors ? (t(), q(U, {
        key: 1,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ]));
  }
}, Gt = ["for"], Qt = { class: "relative mt-2" }, Wt = ["id", "type", "name", "disabled", "placeholder", "aria-describedby"], Xt = ["aria-label"], Jt = {
  key: 0,
  class: "size-5",
  xmlns: "http://www.w3.org/2000/svg",
  fill: "none",
  viewBox: "0 0 24 24",
  "stroke-width": "1.5",
  stroke: "currentColor"
}, Yt = {
  key: 1,
  class: "size-5",
  xmlns: "http://www.w3.org/2000/svg",
  fill: "none",
  viewBox: "0 0 24 24",
  "stroke-width": "1.5",
  stroke: "currentColor"
}, _t = ["id"], en = {
  __name: "Secret",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j(n.setting.value), g = j(!1);
    V(() => n.setting.value, (x) => s.value = x);
    function d() {
      f("update", {
        key: n.setting.key,
        value: s.value
      });
    }
    function r() {
      g.value = !g.value;
    }
    return (x, c) => (t(), a("div", null, [
      i("label", {
        for: e.setting.key,
        class: b(["block text-sm/6 font-medium text-gray-900", { "cursor-not-allowed": !l.value }])
      }, u(e.setting.title), 11, Gt),
      i("div", Qt, [
        P(i("input", {
          id: e.setting.key,
          type: g.value ? "text" : "password",
          name: e.setting.key,
          "onUpdate:modelValue": c[0] || (c[0] = (w) => s.value = w),
          onInput: d,
          disabled: !l.value,
          class: "block w-full rounded-md px-3 py-1.5 pr-10 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6 disabled:bg-indigo-100 disabled:cursor-not-allowed",
          placeholder: e.setting.placeholder,
          "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0,
          autocomplete: "off"
        }, null, 40, Wt), [
          [ne, s.value]
        ]),
        i("button", {
          type: "button",
          onClick: r,
          class: "absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600",
          "aria-label": g.value ? "Hide value" : "Show value"
        }, [
          g.value ? (t(), a("svg", Yt, [...c[2] || (c[2] = [
            i("path", {
              "stroke-linecap": "round",
              "stroke-linejoin": "round",
              d: "M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c1.686 0 3.286-.418 4.685-1.157m1.336-.907A10.45 10.45 0 0 0 22.066 12c-1.292-4.338-5.31-7.5-10.066-7.5-1.258 0-2.467.2-3.6.564m-.84.318L3 3m3.56 3.56A9.953 9.953 0 0 0 2.036 12c1.39 4.171 5.327 7.178 9.964 7.178 2.29 0 4.393-.762 6.08-2.046M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm-3 3a3 3 0 0 0 2.121-.879"
            }, null, -1),
            i("path", {
              "stroke-linecap": "round",
              "stroke-linejoin": "round",
              d: "m3 3 18 18"
            }, null, -1)
          ])])) : (t(), a("svg", Jt, [...c[1] || (c[1] = [
            i("path", {
              "stroke-linecap": "round",
              "stroke-linejoin": "round",
              d: "M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"
            }, null, -1),
            i("path", {
              "stroke-linecap": "round",
              "stroke-linejoin": "round",
              d: "M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"
            }, null, -1)
          ])]))
        ], 8, Xt)
      ]),
      e.setting.description ? (t(), a("p", {
        key: 0,
        id: `${e.setting.key}-description`,
        class: "mt-2 text-sm text-gray-500"
      }, u(e.setting.description), 9, _t)) : v("", !0),
      e.setting.errors ? (t(), q(U, {
        key: 1,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ]));
  }
}, tn = ["for"], nn = { class: "mt-2" }, sn = {
  key: 0,
  class: "flex items-center pl-3 text-gray-500 sm:text-sm"
}, ln = ["id", "name", "disabled", "min", "max", "step", "placeholder", "aria-describedby"], an = {
  key: 1,
  class: "flex items-center pr-3 text-gray-500 sm:text-sm"
}, on = ["id"], rn = {
  __name: "Number",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j(n.setting.value);
    V(() => n.setting.value, (d) => s.value = d);
    function g() {
      const d = s.value, r = d === "" || d === null ? null : globalThis.Number(d);
      f("update", {
        key: n.setting.key,
        value: r
      });
    }
    return (d, r) => (t(), a("div", null, [
      i("label", {
        for: e.setting.key,
        class: b(["block text-sm/6 font-medium text-gray-900", { "cursor-not-allowed": !l.value }])
      }, u(e.setting.title), 11, tn),
      i("div", nn, [
        i("div", {
          class: b(["flex items-stretch rounded-md outline-1 -outline-offset-1 outline-gray-300 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-indigo-600", { "bg-indigo-100": !l.value }])
        }, [
          e.setting.prefix ? (t(), a("span", sn, u(e.setting.prefix), 1)) : v("", !0),
          P(i("input", {
            id: e.setting.key,
            type: "number",
            name: e.setting.key,
            "onUpdate:modelValue": r[0] || (r[0] = (x) => s.value = x),
            onInput: g,
            disabled: !l.value,
            min: e.setting.min,
            max: e.setting.max,
            step: e.setting.step || "any",
            class: b(["block w-full min-w-0 grow bg-transparent px-3 py-1.5 text-base text-gray-900 placeholder:text-gray-400 focus:outline-none sm:text-sm/6 disabled:cursor-not-allowed", { "!pl-1": e.setting.prefix }]),
            placeholder: e.setting.placeholder,
            "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0
          }, null, 42, ln), [
            [K, s.value]
          ]),
          e.setting.suffix ? (t(), a("span", an, u(e.setting.suffix), 1)) : v("", !0)
        ], 2)
      ]),
      e.setting.description ? (t(), a("p", {
        key: 0,
        id: `${e.setting.key}-description`,
        class: "mt-2 text-sm text-gray-500"
      }, u(e.setting.description), 9, on)) : v("", !0),
      e.setting.errors ? (t(), q(U, {
        key: 1,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ]));
  }
}, un = ["for"], dn = { class: "mt-2 flex items-center gap-2" }, cn = ["id", "type", "name", "disabled", "min", "max", "placeholder", "aria-describedby"], gn = ["id"], vn = {
  __name: "Date",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j(n.setting.value), g = $(() => !!n.setting.include_time), d = $(() => g.value ? "datetime-local" : "date");
    V(() => n.setting.value, (c) => s.value = c);
    function r() {
      f("update", {
        key: n.setting.key,
        value: s.value || null
      });
    }
    function x() {
      s.value = null, f("update", {
        key: n.setting.key,
        value: null
      });
    }
    return (c, w) => (t(), a("div", null, [
      i("label", {
        for: e.setting.key,
        class: b(["block text-sm/6 font-medium text-gray-900", { "cursor-not-allowed": !l.value }])
      }, u(e.setting.title), 11, un),
      i("div", dn, [
        P(i("input", {
          id: e.setting.key,
          type: d.value,
          name: e.setting.key,
          "onUpdate:modelValue": w[0] || (w[0] = (C) => s.value = C),
          onInput: r,
          disabled: !l.value,
          min: e.setting.min || void 0,
          max: e.setting.max || void 0,
          class: "block rounded-md px-3 py-1.5 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6 disabled:bg-indigo-100 disabled:cursor-not-allowed",
          placeholder: e.setting.placeholder,
          "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0
        }, null, 40, cn), [
          [ne, s.value]
        ]),
        s.value && l.value ? (t(), a("button", {
          key: 0,
          type: "button",
          onClick: x,
          class: "text-gray-400 hover:text-gray-600",
          "aria-label": "Clear date"
        }, [...w[1] || (w[1] = [
          i("svg", {
            class: "size-5",
            xmlns: "http://www.w3.org/2000/svg",
            fill: "none",
            viewBox: "0 0 24 24",
            "stroke-width": "1.5",
            stroke: "currentColor"
          }, [
            i("path", {
              "stroke-linecap": "round",
              "stroke-linejoin": "round",
              d: "M6 18 18 6M6 6l12 12"
            })
          ], -1)
        ])])) : v("", !0)
      ]),
      e.setting.description ? (t(), a("p", {
        key: 0,
        id: `${e.setting.key}-description`,
        class: "mt-2 text-sm text-gray-500"
      }, u(e.setting.description), 9, gn)) : v("", !0),
      e.setting.errors ? (t(), q(U, {
        key: 1,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ]));
  }
}, yn = {
  key: 0,
  class: "mt-1 text-xs text-gray-500"
}, mn = { key: 0 }, fn = { key: 1 }, bn = { key: 2 }, xn = { class: "ml-1 text-gray-400" }, hn = ["disabled"], kn = { class: "space-y-2" }, pn = ["value", "checked", "onChange", "disabled"], wn = { class: "min-w-0" }, $n = { class: "text-sm font-medium text-gray-900" }, Cn = {
  key: 0,
  class: "text-sm text-gray-500"
}, Bn = ["id"], In = {
  __name: "MultiSelect",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j([...n.setting.value || []]);
    V(() => n.setting.value, (c) => {
      s.value = [...c || []];
    });
    const g = $(() => s.value.length), d = $(() => n.setting.max_selections != null && g.value >= n.setting.max_selections);
    function r(c) {
      return s.value.includes(c);
    }
    function x(c) {
      if (!l.value) return;
      const w = s.value.indexOf(c);
      if (w >= 0)
        s.value.splice(w, 1);
      else {
        if (d.value) return;
        s.value.push(c);
      }
      f("update", {
        key: n.setting.key,
        value: [...s.value]
      });
    }
    return (c, w) => (t(), a("div", null, [
      i("label", {
        class: b(["block text-sm/6 font-medium text-gray-900", { "cursor-not-allowed": !l.value }])
      }, u(e.setting.title), 3),
      e.setting.min_selections || e.setting.max_selections ? (t(), a("div", yn, [
        e.setting.min_selections && e.setting.max_selections ? (t(), a("span", mn, " Select " + u(e.setting.min_selections) + "–" + u(e.setting.max_selections) + " options ", 1)) : e.setting.min_selections ? (t(), a("span", fn, " Select at least " + u(e.setting.min_selections), 1)) : (t(), a("span", bn, " Select up to " + u(e.setting.max_selections), 1)),
        i("span", xn, "(" + u(g.value) + " selected)", 1)
      ])) : v("", !0),
      i("fieldset", {
        class: "mt-2",
        disabled: !l.value
      }, [
        i("div", kn, [
          (t(!0), a(T, null, N(e.setting.options, (C) => (t(), a("label", {
            key: C.value,
            class: b(["flex items-start gap-3 rounded-md border px-3 py-2.5 transition-colors cursor-pointer", [
              r(C.value) ? "border-indigo-600 bg-indigo-50" : "border-gray-200 hover:border-gray-300",
              l.value ? "" : "cursor-not-allowed opacity-60",
              d.value && !r(C.value) ? "opacity-40 cursor-not-allowed" : ""
            ]])
          }, [
            i("input", {
              type: "checkbox",
              value: C.value,
              checked: r(C.value),
              onChange: (I) => x(C.value),
              disabled: !l.value || d.value && !r(C.value),
              class: "mt-0.5 size-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600 disabled:cursor-not-allowed"
            }, null, 40, pn),
            i("div", wn, [
              i("p", $n, u(C.title), 1),
              C.description ? (t(), a("p", Cn, u(C.description), 1)) : v("", !0)
            ])
          ], 2))), 128))
        ])
      ], 8, hn),
      e.setting.description ? (t(), a("p", {
        key: 1,
        id: `${e.setting.key}-description`,
        class: "mt-2 text-sm text-gray-500"
      }, u(e.setting.description), 9, Bn)) : v("", !0),
      e.setting.errors ? (t(), q(U, {
        key: 2,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ]));
  }
}, Sn = ["for"], jn = { class: "relative" }, qn = { class: "absolute inset-y-0 right-0 flex items-center pr-2 gap-1" }, zn = {
  key: 0,
  class: "size-4 animate-spin text-gray-400",
  xmlns: "http://www.w3.org/2000/svg",
  fill: "none",
  viewBox: "0 0 24 24"
}, En = {
  key: 0,
  class: "flex items-center justify-center py-3 text-gray-400"
}, On = {
  key: 1,
  class: "flex items-center justify-center py-3"
}, Mn = ["id"], Vn = {
  __name: "Combobox",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = $(() => n.setting.search_url), g = $(() => !!s.value), d = j(null), r = j(""), x = j([]), c = j(!1);
    let w = null;
    const C = (y) => {
      if (!y) return null;
      const h = x.value.length ? x.value : n.setting.options || [];
      let o = y;
      typeof y == "object" && y.value && (o = y.value);
      const k = h.find((z) => z.value === o);
      return k || (typeof y == "object" && y.value && y.title ? y : null);
    };
    d.value = C(n.setting.value), V(() => n.setting.value, (y) => {
      d.value = C(y);
    });
    const I = $(() => {
      if (g.value) return x.value;
      const y = n.setting.options || [];
      if (r.value === "") return y;
      const h = r.value.toLowerCase();
      return y.filter((o) => o.title.toLowerCase().includes(h) || o.description && o.description.toLowerCase().includes(h) || o.value.toLowerCase().includes(h));
    });
    async function B(y) {
      if (s.value) {
        c.value = !0;
        try {
          const h = window == null ? void 0 : window.axios;
          if (!h) return;
          const o = s.value.includes("?") ? "&" : "?", k = `${s.value}${o}query=${encodeURIComponent(y)}`, z = await h.get(k);
          x.value = z.data || [];
        } catch (h) {
          console.error("Combobox search failed:", h), x.value = [];
        } finally {
          c.value = !1;
        }
      }
    }
    function L(y) {
      if (r.value = y.target.value, !!g.value) {
        if (clearTimeout(w), r.value.length === 0) {
          x.value = [], c.value = !1;
          return;
        }
        c.value = !0, w = setTimeout(() => B(r.value), 300);
      }
    }
    function E(y) {
      d.value = y, r.value = "", f("update", {
        key: n.setting.key,
        value: (y == null ? void 0 : y.value) ?? null
      });
    }
    function M() {
      d.value = null, r.value = "", x.value = [], f("update", {
        key: n.setting.key,
        value: null
      });
    }
    return (y, h) => (t(), a("div", null, [
      i("label", {
        for: e.setting.key,
        class: b(["block text-sm/6 font-medium text-gray-900", { "cursor-not-allowed": !l.value }])
      }, u(e.setting.title), 11, Sn),
      A(m(ge), {
        as: "div",
        class: "mt-2",
        modelValue: d.value,
        "onUpdate:modelValue": E,
        disabled: !l.value,
        nullable: ""
      }, {
        default: F(() => [
          i("div", jn, [
            A(m(ve), {
              id: e.setting.key,
              class: "block w-full rounded-md py-1.5 pl-3 pr-16 text-base text-gray-900 outline-1 -outline-offset-1 outline-gray-300 placeholder:text-gray-400 focus:outline-2 focus:-outline-offset-2 focus:outline-indigo-600 sm:text-sm/6 disabled:bg-indigo-100 disabled:cursor-not-allowed",
              displayValue: (o) => (o == null ? void 0 : o.title) ?? "",
              onChange: L,
              placeholder: e.setting.placeholder || "Search...",
              "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0,
              autocomplete: "off"
            }, null, 8, ["id", "displayValue", "placeholder", "aria-describedby"]),
            i("div", qn, [
              c.value ? (t(), a("svg", zn, [...h[0] || (h[0] = [
                i("circle", {
                  class: "opacity-25",
                  cx: "12",
                  cy: "12",
                  r: "10",
                  stroke: "currentColor",
                  "stroke-width": "4"
                }, null, -1),
                i("path", {
                  class: "opacity-75",
                  fill: "currentColor",
                  d: "M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                }, null, -1)
              ])])) : v("", !0),
              d.value && l.value ? (t(), a("button", {
                key: 1,
                type: "button",
                onClick: ee(M, ["stop"]),
                class: "text-gray-400 hover:text-gray-600",
                "aria-label": "Clear selection"
              }, [
                A(m(ie), { class: "size-4" })
              ])) : v("", !0),
              A(m(ye), { class: "text-gray-400 hover:text-gray-600" }, {
                default: F(() => [
                  A(m(xe), { class: "size-5" })
                ]),
                _: 1
              })
            ]),
            A(m(me), { class: "absolute z-10 mt-1 max-h-60 w-full overflow-auto rounded-md bg-white py-1 text-base shadow-lg ring-1 ring-black/5 focus:outline-none sm:text-sm" }, {
              default: F(() => [
                I.value.length === 0 && r.value !== "" && !c.value ? (t(), a("div", En, [...h[1] || (h[1] = [
                  i("svg", {
                    class: "size-5",
                    xmlns: "http://www.w3.org/2000/svg",
                    fill: "none",
                    viewBox: "0 0 24 24",
                    "stroke-width": "1.5",
                    stroke: "currentColor"
                  }, [
                    i("path", {
                      "stroke-linecap": "round",
                      "stroke-linejoin": "round",
                      d: "m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"
                    }),
                    i("path", {
                      "stroke-linecap": "round",
                      "stroke-linejoin": "round",
                      d: "m6 18 12-12"
                    })
                  ], -1)
                ])])) : v("", !0),
                c.value ? (t(), a("div", On, [...h[2] || (h[2] = [
                  i("svg", {
                    class: "size-5 animate-spin text-gray-400",
                    xmlns: "http://www.w3.org/2000/svg",
                    fill: "none",
                    viewBox: "0 0 24 24"
                  }, [
                    i("circle", {
                      class: "opacity-25",
                      cx: "12",
                      cy: "12",
                      r: "10",
                      stroke: "currentColor",
                      "stroke-width": "4"
                    }),
                    i("path", {
                      class: "opacity-75",
                      fill: "currentColor",
                      d: "M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                    })
                  ], -1)
                ])])) : v("", !0),
                (t(!0), a(T, null, N(I.value, (o) => (t(), q(m(fe), {
                  key: o.value,
                  value: o,
                  as: "template"
                }, {
                  default: F(({ active: k, selected: z }) => [
                    i("li", {
                      class: b(["relative cursor-pointer select-none py-2 pl-3 pr-9", k ? "bg-indigo-600 text-white" : "text-gray-900"])
                    }, [
                      i("div", null, [
                        i("span", {
                          class: b(["block truncate", z ? "font-semibold" : "font-normal"])
                        }, u(o.title), 3),
                        o.description ? (t(), a("span", {
                          key: 0,
                          class: b(["block truncate text-sm", k ? "text-indigo-200" : "text-gray-500"])
                        }, u(o.description), 3)) : v("", !0)
                      ]),
                      z ? (t(), a("span", {
                        key: 0,
                        class: b(["absolute inset-y-0 right-0 flex items-center pr-4", k ? "text-white" : "text-indigo-600"])
                      }, [
                        A(m(se), { class: "size-5" })
                      ], 2)) : v("", !0)
                    ], 2)
                  ]),
                  _: 2
                }, 1032, ["value"]))), 128))
              ]),
              _: 1
            })
          ])
        ]),
        _: 1
      }, 8, ["modelValue", "disabled"]),
      e.setting.description ? (t(), a("p", {
        key: 0,
        id: `${e.setting.key}-description`,
        class: "mt-2 text-sm text-gray-500"
      }, u(e.setting.description), 9, Mn)) : v("", !0),
      e.setting.errors ? (t(), q(U, {
        key: 1,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ]));
  }
}, Ln = ["for"], Tn = {
  key: 0,
  class: "mt-1 text-xs text-gray-500"
}, Un = { key: 0 }, An = { key: 1 }, Dn = { key: 2 }, Fn = { class: "ml-1 text-gray-400" }, Nn = { class: "relative mt-2" }, Rn = ["onClick", "aria-label"], Pn = ["id", "placeholder", "aria-describedby", "disabled"], Hn = {
  key: 0,
  class: "absolute z-10 mt-1 max-h-48 w-full overflow-auto rounded-md bg-white py-1 text-base shadow-lg ring-1 ring-black/5 focus:outline-none sm:text-sm"
}, Zn = ["onMousedown"], Kn = { class: "block truncate" }, Gn = { class: "block truncate italic" }, Qn = ["id"], Wn = {
  __name: "Tags",
  props: {
    setting: {
      type: Object,
      required: !0
    },
    disabled: {
      type: Boolean,
      required: !1,
      default: !1
    }
  },
  emits: ["update"],
  setup(e, { emit: p }) {
    const n = e, f = p, l = $(() => !n.disabled && !!n.setting.is_editable), s = j([...n.setting.value || []]), g = j(""), d = j(!1), r = j(-1), x = j(null), c = $(() => (n.setting.suggestions || []).length > 0), w = $(() => n.setting.allow_custom !== !1);
    V(() => n.setting.value, (S) => {
      s.value = [...S || []];
    });
    const C = $(() => n.setting.max_tags != null && s.value.length >= n.setting.max_tags), I = $(() => {
      if (!c.value) return [];
      const S = n.setting.suggestions || [], D = g.value.toLowerCase();
      return S.filter((O) => s.value.includes(O.value) ? !1 : D ? O.title.toLowerCase().includes(D) || O.value.toLowerCase().includes(D) || O.description && O.description.toLowerCase().includes(D) : !0);
    }), B = $(() => {
      if (!w.value || !g.value.trim() || !c.value) return !1;
      const S = g.value.trim();
      return s.value.includes(S) ? !1 : !(n.setting.suggestions || []).some((O) => O.value === S || O.title.toLowerCase() === S.toLowerCase());
    }), L = $(() => I.value.length + (B.value ? 1 : 0));
    function E(S) {
      const D = S.trim();
      return !D || !l.value || C.value || s.value.includes(D) ? !1 : (s.value.push(D), Y(), !0);
    }
    function M(S) {
      l.value && (s.value.splice(S, 1), Y());
    }
    function y(S) {
      E(S.value) && (g.value = "", r.value = -1, Z());
    }
    function h() {
      E(g.value) && (g.value = "", r.value = -1, Z());
    }
    function o(S) {
      if (d.value && L.value > 0) {
        if (S.key === "ArrowDown") {
          S.preventDefault(), r.value = (r.value + 1) % L.value;
          return;
        }
        if (S.key === "ArrowUp") {
          S.preventDefault(), r.value = r.value <= 0 ? L.value - 1 : r.value - 1;
          return;
        }
        if (S.key === "Enter" && r.value >= 0) {
          S.preventDefault(), r.value < I.value.length ? y(I.value[r.value]) : h();
          return;
        }
        if (S.key === "Escape") {
          S.preventDefault(), Z();
          return;
        }
      }
      S.key === "Enter" || S.key === "," ? (S.preventDefault(), (w.value || !c.value) && E(g.value) && (g.value = "", Z())) : S.key === "Backspace" && g.value === "" && s.value.length > 0 && M(s.value.length - 1);
    }
    function k() {
      r.value = -1, c.value && (d.value = !0);
    }
    function z() {
      c.value && (d.value = !0);
    }
    function H() {
      setTimeout(() => {
        d.value = !1, r.value = -1, g.value.trim() && (w.value || !c.value) && (E(g.value), g.value = "");
      }, 150);
    }
    function Z() {
      d.value = !1, r.value = -1;
    }
    function Y() {
      f("update", {
        key: n.setting.key,
        value: [...s.value]
      });
    }
    return (S, D) => (t(), a("div", null, [
      i("label", {
        for: e.setting.key,
        class: b(["block text-sm/6 font-medium text-gray-900", { "cursor-not-allowed": !l.value }])
      }, u(e.setting.title), 11, Ln),
      e.setting.min_tags || e.setting.max_tags ? (t(), a("div", Tn, [
        e.setting.min_tags && e.setting.max_tags ? (t(), a("span", Un, u(e.setting.min_tags) + "–" + u(e.setting.max_tags) + " tags ", 1)) : e.setting.min_tags ? (t(), a("span", An, " At least " + u(e.setting.min_tags), 1)) : (t(), a("span", Dn, " Up to " + u(e.setting.max_tags), 1)),
        i("span", Fn, "(" + u(s.value.length) + ")", 1)
      ])) : v("", !0),
      i("div", Nn, [
        i("div", {
          class: b(["flex flex-wrap items-center gap-1.5 rounded-md border px-2 py-1.5 outline-1 -outline-offset-1 outline-gray-300 focus-within:outline-2 focus-within:-outline-offset-2 focus-within:outline-indigo-600", { "bg-indigo-100 cursor-not-allowed": !l.value }])
        }, [
          (t(!0), a(T, null, N(s.value, (O, Q) => (t(), a("span", {
            key: O,
            class: "inline-flex items-center gap-1 rounded-md bg-indigo-50 px-2 py-0.5 text-sm font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20"
          }, [
            ae(u(O) + " ", 1),
            l.value ? (t(), a("button", {
              key: 0,
              type: "button",
              onClick: (le) => M(Q),
              class: "text-indigo-400 hover:text-indigo-600",
              "aria-label": `Remove ${O}`
            }, [
              A(m(ie), { class: "size-3.5" })
            ], 8, Rn)) : v("", !0)
          ]))), 128)),
          l.value && !C.value ? P((t(), a("input", {
            key: 0,
            ref_key: "inputEl",
            ref: x,
            id: e.setting.key,
            "onUpdate:modelValue": D[0] || (D[0] = (O) => g.value = O),
            type: "text",
            class: "min-w-[120px] flex-1 border-0 bg-transparent px-1 py-0.5 text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-0",
            placeholder: s.value.length === 0 ? e.setting.placeholder || "Add a tag..." : "",
            "aria-describedby": e.setting.description ? `${e.setting.key}-description` : void 0,
            onKeydown: o,
            onInput: k,
            onFocus: z,
            onBlur: H,
            disabled: !l.value,
            autocomplete: "off"
          }, null, 40, Pn)), [
            [K, g.value]
          ]) : v("", !0)
        ], 2),
        d.value && (I.value.length > 0 || B.value) ? (t(), a("ul", Hn, [
          (t(!0), a(T, null, N(I.value, (O, Q) => (t(), a("li", {
            key: O.value,
            onMousedown: ee((le) => y(O), ["prevent"]),
            class: b(["relative cursor-pointer select-none py-2 pl-3 pr-9", Q === r.value ? "bg-indigo-600 text-white" : "text-gray-900"])
          }, [
            i("div", null, [
              i("span", Kn, u(O.title), 1),
              O.description ? (t(), a("span", {
                key: 0,
                class: b(["block truncate text-sm", Q === r.value ? "text-indigo-200" : "text-gray-500"])
              }, u(O.description), 3)) : v("", !0)
            ])
          ], 42, Zn))), 128)),
          B.value ? (t(), a("li", {
            key: 0,
            onMousedown: ee(h, ["prevent"]),
            class: b(["relative cursor-pointer select-none py-2 pl-3 pr-9 border-t border-gray-100", r.value === I.value.length ? "bg-indigo-600 text-white" : "text-gray-900"])
          }, [
            i("span", Gn, u(g.value.trim()), 1)
          ], 34)) : v("", !0)
        ])) : v("", !0)
      ]),
      e.setting.description ? (t(), a("p", {
        key: 1,
        id: `${e.setting.key}-description`,
        class: "mt-2 text-sm text-gray-500"
      }, u(e.setting.description), 9, Qn)) : v("", !0),
      e.setting.errors ? (t(), q(U, {
        key: 2,
        errors: e.setting.errors
      }, null, 8, ["errors"])) : v("", !0)
    ]));
  }
}, Xn = { class: "text-sm/6 font-medium text-gray-900" }, Jn = {
  key: 0,
  class: "mt-1 text-sm text-gray-500"
}, Yn = {
  __name: "Info",
  props: {
    setting: {
      type: Object,
      required: !0
    }
  },
  setup(e) {
    return (p, n) => (t(), a("div", null, [
      i("h3", Xn, u(e.setting.title), 1),
      e.setting.description ? (t(), a("p", Jn, u(e.setting.description), 1)) : v("", !0)
    ]));
  }
}, _n = { class: "gap-y-6 grid" }, es = {
  key: 0,
  class: "bg-red-50 border border-red-200 rounded p-4 mb-4",
  role: "alert"
}, ts = { class: "text-red-600 text-sm mt-1" }, ns = { key: 0 }, ss = { key: 1 }, is = { key: 1 }, ls = { class: "text-red-500 p-2" }, as = { class: "border border-gray-200 rounded-lg p-4" }, os = {
  key: 0,
  class: "px-2 text-sm font-medium text-gray-900"
}, rs = {
  key: 1,
  class: "text-sm text-gray-500 mb-4"
}, us = { class: "gap-y-6 grid" }, ds = { key: 0 }, cs = { key: 1 }, gs = { key: 1 }, vs = { class: "text-red-500 p-2" }, ys = ["disabled"], ms = {
  __name: "Settings",
  props: {
    initialSettings: {
      type: Object,
      required: !0
    },
    layout: {
      type: Array,
      default: null
    },
    endpoint: {
      type: String,
      default: "/settings"
    },
    saveButtonText: {
      type: String,
      default: "Save"
    },
    showSaveButton: {
      type: Boolean,
      default: !0
    }
  },
  emits: ["saved", "error", "update", "beforeSave"],
  setup(e, { expose: p, emit: n }) {
    const f = e, l = n, { settings: s, errors: g, isLoading: d, isSaved: r, updateSetting: x, save: c } = he(
      f.initialSettings,
      f.endpoint
    );
    V(() => f.initialSettings, (y) => {
      s.value = y;
    });
    const w = j(null);
    oe((y, h, o) => (console.error("Error rendering setting component:", y, o), w.value = { error: y, info: o }, l("error", { error: y, info: o }), !1));
    function C(y) {
      if (!y) return !0;
      const h = s.value[y.key];
      if (!h) return !0;
      const o = h.value, k = o && typeof o == "object" && "value" in o ? o.value : o;
      switch (y.operator) {
        case "equals":
          return k == y.value;
        case "not_equals":
          return k != y.value;
        case "in":
          return Array.isArray(y.value) && y.value.includes(k);
        case "not_in":
          return Array.isArray(y.value) && !y.value.includes(k);
        case "truthy":
          return !!k;
        case "falsy":
          return !k;
        default:
          return !0;
      }
    }
    function I(y) {
      const h = s.value[y];
      return !h || !h.condition ? !0 : C(h.condition);
    }
    function B(y) {
      return y.children ? y.children.some((h) => h.type === "setting" ? I(h.key) : h.type === "group" ? B(h) : !0) : !0;
    }
    const L = $(() => f.layout && f.layout.length > 0 ? f.layout : Object.keys(s.value || {}).map((y) => ({ type: "setting", key: y })));
    function E({ key: y, value: h }) {
      x(y, h), l("update", { key: y, value: h });
    }
    async function M() {
      let y = !1;
      if (l("beforeSave", { cancel: () => {
        y = !0;
      } }), y) return;
      const h = await c();
      h.success ? l("saved", h) : l("error", h);
    }
    return p({
      settings: s,
      errors: g,
      isLoading: d,
      isSaved: r,
      updateSetting: x,
      save: M
    }), (y, h) => (t(), a("div", _n, [
      w.value ? (t(), a("div", es, [
        h[0] || (h[0] = i("strong", { class: "text-red-800" }, "Error rendering settings:", -1)),
        i("p", ts, u(w.value.error.message), 1)
      ])) : v("", !0),
      (t(!0), a(T, null, N(L.value, (o) => (t(), a(T, {
        key: o.key || o.id
      }, [
        o.type === "setting" && m(s)[o.key] ? (t(), a(T, { key: 0 }, [
          m(s)[o.key].condition ? (t(), q(_, {
            key: 0,
            "enter-active-class": "oulaa-reveal-enter-active",
            "leave-active-class": "oulaa-reveal-leave-active",
            "enter-from-class": "oulaa-reveal-enter-from",
            "leave-to-class": "oulaa-reveal-leave-to"
          }, {
            default: F(() => [
              I(o.key) ? (t(), a("div", ns, [
                m(R)(m(s)[o.key].type) ? (t(), q(X(m(R)(m(s)[o.key].type)), {
                  key: 0,
                  setting: m(s)[o.key],
                  onUpdate: E,
                  disabled: m(d)
                }, null, 40, ["setting", "disabled"])) : v("", !0)
              ])) : v("", !0)
            ]),
            _: 2
          }, 1024)) : m(s)[o.key].condition ? v("", !0) : (t(), a("div", ss, [
            m(R)(m(s)[o.key].type) ? (t(), q(X(m(R)(m(s)[o.key].type)), {
              key: 0,
              setting: m(s)[o.key],
              onUpdate: E,
              disabled: m(d)
            }, null, 40, ["setting", "disabled"])) : (t(), a("div", is, [
              J(y.$slots, "unknown-type", {
                setting: m(s)[o.key]
              }, () => [
                i("div", ls, " Unknown setting type: " + u(m(s)[o.key].type), 1)
              ])
            ]))
          ]))
        ], 64)) : o.type === "group" && B(o) ? J(y.$slots, `group-${o.id}`, {
          key: 1,
          group: o,
          settings: m(s),
          isLoading: m(d)
        }, () => [
          i("fieldset", as, [
            o.title ? (t(), a("legend", os, u(o.title), 1)) : v("", !0),
            o.description ? (t(), a("p", rs, u(o.description), 1)) : v("", !0),
            i("div", us, [
              (t(!0), a(T, null, N(o.children, (k) => {
                var z, H;
                return t(), a(T, {
                  key: k.key || k.id
                }, [
                  k.type === "setting" && ((z = m(s)[k.key]) != null && z.condition) ? (t(), q(_, {
                    key: 0,
                    "enter-active-class": "oulaa-reveal-enter-active",
                    "leave-active-class": "oulaa-reveal-leave-active",
                    "enter-from-class": "oulaa-reveal-enter-from",
                    "leave-to-class": "oulaa-reveal-leave-to"
                  }, {
                    default: F(() => [
                      I(k.key) && m(s)[k.key] ? (t(), a("div", ds, [
                        m(R)(m(s)[k.key].type) ? (t(), q(X(m(R)(m(s)[k.key].type)), {
                          key: 0,
                          setting: m(s)[k.key],
                          onUpdate: E,
                          disabled: m(d)
                        }, null, 40, ["setting", "disabled"])) : v("", !0)
                      ])) : v("", !0)
                    ]),
                    _: 2
                  }, 1024)) : k.type === "setting" && !((H = m(s)[k.key]) != null && H.condition) && m(s)[k.key] ? (t(), a("div", cs, [
                    m(R)(m(s)[k.key].type) ? (t(), q(X(m(R)(m(s)[k.key].type)), {
                      key: 0,
                      setting: m(s)[k.key],
                      onUpdate: E,
                      disabled: m(d)
                    }, null, 40, ["setting", "disabled"])) : (t(), a("div", gs, [
                      J(y.$slots, "unknown-type", {
                        setting: m(s)[k.key]
                      }, () => [
                        i("div", vs, " Unknown setting type: " + u(m(s)[k.key].type), 1)
                      ])
                    ]))
                  ])) : v("", !0)
                ], 64);
              }), 128))
            ])
          ])
        ]) : v("", !0)
      ], 64))), 128)),
      J(y.$slots, "actions", {
        save: M,
        isLoading: m(d),
        isSaved: m(r)
      }, () => [
        e.showSaveButton ? (t(), a("button", {
          key: 0,
          onClick: M,
          disabled: m(d)
        }, u(m(d) ? "Saving..." : e.saveButtonText), 9, ys)) : v("", !0)
      ])
    ]));
  }
}, te = {
  boolean: Ie,
  text_area: Me,
  text: Fe,
  int_range: Xe,
  float_range: at,
  enum: ft,
  file: Ot,
  color: Kt,
  secret: en,
  number: rn,
  date: vn,
  multi_select: In,
  combobox: Vn,
  tags: Wn,
  info: Yn
};
function ks(e) {
  if (!e || typeof e.component != "function")
    throw new Error("Invalid Vue app instance provided to registerComponents");
  try {
    Object.entries(te).forEach(([p, n]) => {
      e.component(`oulaa-${p}`, n);
    }), e.component("oulaa-settings", ms);
  } catch (p) {
    throw console.error("Failed to register Oulaa components:", p), p;
  }
}
function ps(e, p) {
  te[e] = p;
}
function R(e) {
  return te[e] ?? null;
}
export {
  Ie as BooleanComponent,
  Kt as ColorComponent,
  Vn as ComboboxComponent,
  vn as DateComponent,
  ft as EnumComponent,
  Ot as FileComponent,
  at as FloatRangeComponent,
  Yn as InfoComponent,
  Xe as IntRangeComponent,
  In as MultiSelectComponent,
  rn as NumberComponent,
  en as SecretComponent,
  ms as SettingsComponent,
  Wn as TagsComponent,
  Me as TextAreaComponent,
  Fe as TextComponent,
  R as getComponentFor,
  ps as registerComponent,
  ks as registerComponents,
  he as useSettings
};
