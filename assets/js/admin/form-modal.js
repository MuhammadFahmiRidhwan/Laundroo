import { openModal, api, setLoading, toast, showErrors, clearErrors } from '../ui.js';

/**
 * Modal berisi form dari <template id="...">. Mengisi nilai awal, validasi, kirim via fetch + CSRF.
 * @param {{title:string, templateId:string, values?:object, action:string, onReady?:(form:HTMLFormElement)=>void, onSaved?:()=>void}} o
 */
export function openFormModal({ title, templateId, values = {}, action, onReady, onSaved }) {
  const form = document.getElementById(templateId).content.firstElementChild.cloneNode(true);
  Object.entries(values).forEach(([name, v]) => { if (form.elements[name]) form.elements[name].value = v ?? ''; });

  const modal = openModal({ title, content: form });
  form.querySelector('[data-cancel]').addEventListener('click', modal.close);
  onReady?.(form);

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearErrors(form);
    if (!form.reportValidity()) return;
    const btn = form.querySelector('[type=submit]');
    setLoading(btn, true);
    const res = await api(action, { body: Object.fromEntries(new FormData(form)) });
    if (res.ok) {
      toast(res.message ?? 'Berhasil', 'success');
      await modal.close();
      onSaved?.();
    } else {
      showErrors(form, res.errors);
      toast(res.message ?? 'Terjadi kesalahan', 'error');
      setLoading(btn, false);
    }
  });
  return modal;
}
