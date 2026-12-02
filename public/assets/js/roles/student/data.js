// Bereid de door Laravel aangeleverde gegevens voor op gebruik in de studentweergaven.

const studentData = window.LARAVEL_DATA || {};
const phasePointTarget = studentData.phasePointTarget || 1200;

// Rond voor weergave af op stappen van vijf procent.
function displayPointPercent(value) {
  const percentage = Math.max(0, Math.min(100, Number(value) || 0));
  return Math.round(percentage / 5) * 5;
}

// Geef het afgeronde percentage weer met een procentteken.
function pointPercentLabel(value) {
  return displayPointPercent(value) + "%";
}

// Bepaal de vaardigheidsstatus bij het percentage.
function competencyLevel(percentage) {
  if (percentage >= 75) return { key: "completed", label: "Bekwaam", detail: "Voldoende zelfstandig beheerst" };
  if (percentage >= 55) return { key: "active", label: "In ontwikkeling", detail: "Basis aanwezig, verbetering nodig" };
  return { key: "todo", label: "Aandacht nodig", detail: "Extra ontwikkeling nodig" };
}

// Kopieer de lijst zodat een andere sortering de bronlijst niet wijzigt.
function copyStudentList(key) {
  const items = studentData[key];
  return Array.isArray(items) ? [...items] : [];
}

const outcomes = copyStudentList("outcomes");
const phases = copyStudentList("phases");
const assignments = copyStudentList("assignments");
const records = copyStudentList("records");

// Elk project en zijn urenregistratie horen bij precies één fase.
for (const project of assignments) {
  project.phases = [project.phase || project.phases?.[0] || "OF"];
}
for (const record of records) {
  const project = assignments.find((item) => Number(item.id) === Number(record.assignmentId));
  record.phases = [project?.phases[0] || record.phases?.[0] || "OF"];
}
const hourApprovals = copyStudentList("hourApprovals");

// Bewaar de bestaande keuze per fase, ook wanneer een projectstatus later verandert.
const currentWorkByPhase = Object.fromEntries(phases.map(([phaseCode]) => {
  const assignment = assignments.find((item) => item.phase === phaseCode && item.status !== "completed")
    || assignments.find((item) => item.phase === phaseCode);
  return [phaseCode, assignment];
}));

// Zoek de naam bij de fasecode en gebruik zo nodig de opgegeven terugvalwaarde.
function studentPhaseName(code, fallback = code) {
  return phases.find(([phaseCode]) => phaseCode === code)?.[1] || fallback;
}

// Bewaar de gekozen leeruitkomst zolang die bij de fase en het vaardigheidstype past.
function updateOutcomeFilter(select, phaseCode, kind) {
  const previous = select.value;
  const available = outcomes.filter((item) => item.phase === phaseCode && item.kind === kind);
  const label = kind === 'Softskills' ? 'soft' : 'hard';
  select.innerHTML = '<option value="all">Alle ' + label + ' skills</option>' + available.map((item) => '<option value="' + esc(item.code) + '">' + esc(item.short) + '</option>').join('');
  select.value = available.some((item) => item.code === previous) ? previous : 'all';
}

// Tel de berichten of reflecties die aan leeruitkomsten in de gekozen fase hangen.
function countItemsInPhase(items, phaseCode) {
  if (phaseCode === "all") return items.length;
  return items.filter((item) => outcomes.find((outcome) => outcome.code === item.code)?.phase === phaseCode).length;
}
