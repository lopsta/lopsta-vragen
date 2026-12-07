function answered(v) { return !(v === undefined || v === null || v === '' || (Array.isArray(v) && v.length === 0)); }
export function evaluateCondition(c, answers) {
  if (Array.isArray(c?.all)) return c.all.every(x => evaluateCondition(x, answers));
  if (Array.isArray(c?.any)) return c.any.some(x => evaluateCondition(x, answers));
  if (c?.not) return !evaluateCondition(c.not, answers);
  const id = c?.questionId || c?.question; const a = answers[id]; const v = c?.value;
  switch (c?.operator || 'equals') {
    case 'equals': return a === v; case 'notEquals': return a !== v; case 'in': return Array.isArray(v) && v.includes(a); case 'notIn': return Array.isArray(v) && !v.includes(a);
    case 'contains': return Array.isArray(a) ? a.includes(v) : String(a || '').includes(String(v || ''));
    case 'greaterThan': return Number(a) > Number(v); case 'greaterOrEqual': return Number(a) >= Number(v); case 'lessThan': return Number(a) < Number(v); case 'lessOrEqual': return Number(a) <= Number(v);
    case 'answered': return answered(a); case 'notAnswered': return !answered(a); default: return false;
  }
}
export function isVisible(survey, targetType, targetId, answers) { return (survey.logic || []).filter(r => r.targetType === targetType && r.targetId === targetId).every(r => evaluateCondition(r.condition, answers)); }
export function visibleSections(survey, answers) { return [...survey.sections].sort((a,b)=>a.order-b.order).filter(s => isVisible(survey,'section',s.id,answers)); }
export function questionsForSection(survey, section, answers) { const map = Object.fromEntries(survey.questions.map(q=>[q.id,q])); return section.questionIds.map(id=>map[id]).filter(Boolean).filter(q=>isVisible(survey,'question',q.id,answers)); }
export function validateQuestion(q, value) { if (!q.required && (value === undefined || value === null || value === '' || (Array.isArray(value) && !value.length))) return ''; if (q.required && (value === undefined || value === null || value === '' || (Array.isArray(value) && !value.length))) return 'Bitte beantworten Sie diese Frage.'; if (q.type === 'ranking' && q.required && value.length !== q.options.length) return 'Bitte ordnen Sie alle Elemente.'; if (q.type === 'matrix' && q.required && Object.keys(value || {}).length !== q.rows.length) return 'Bitte beantworten Sie alle Zeilen.'; return ''; }
