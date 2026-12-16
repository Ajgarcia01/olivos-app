const ok = typeof navigator !== 'undefined' && 'vibrate' in navigator

export function useHaptic() {
  function tap()     { ok && navigator.vibrate(18) }
  function success() { ok && navigator.vibrate(40) }
  function error()   { ok && navigator.vibrate([60, 40, 60]) }
  function deleted() { ok && navigator.vibrate([30, 20, 80]) }

  return { tap, success, error, deleted }
}
