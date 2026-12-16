import { reactive } from 'vue'

interface PageHeaderState {
  active:  boolean
  title:   string
  saving:  boolean
  onBack:  (() => void) | null
  onSave:  (() => void) | null
}

const state = reactive<PageHeaderState>({
  active:  false,
  title:   '',
  saving:  false,
  onBack:  null,
  onSave:  null,
})

export function usePageHeader() {
  function setHeader(cfg: Omit<PageHeaderState, 'active'>) {
    state.title   = cfg.title
    state.saving  = cfg.saving ?? false
    state.onBack  = cfg.onBack
    state.onSave  = cfg.onSave
    state.active  = true
  }

  function setSaving(val: boolean) {
    state.saving = val
  }

  function clearHeader() {
    state.active = false
  }

  return { state, setHeader, setSaving, clearHeader }
}
