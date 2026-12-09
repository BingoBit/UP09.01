function cellVal(td) {
  var sel = td.querySelector('select');
  if (sel && sel.selectedIndex >= 0) return sel.options[sel.selectedIndex].text;
  var inp = td.querySelector('input:not([type="hidden"])');
  if (inp) return inp.value;
  return (td.textContent || '').replace(/\s+/g, ' ').trim();
}

function compare(a, b, dir) {
  var da = Date.parse(a);
  var db = Date.parse(b);
  if (!isNaN(da) && !isNaN(db) && /^\d{4}-\d{2}-\d{2}/.test(a) && /^\d{4}-\d{2}-\d{2}/.test(b)) {
    return (da - db) * dir;
  }
  var na = parseFloat(String(a).replace(',', '.'));
  var nb = parseFloat(String(b).replace(',', '.'));
  var numA = /^-?\d+([.,]\d+)?$/.test(a);
  var numB = /^-?\d+([.,]\d+)?$/.test(b);
  if (numA && numB) return (na - nb) * dir;
  return a.localeCompare(b, 'ru', { numeric: true, sensitivity: 'base' }) * dir;
}

function applySortMarker(doc, col) {
  var marker = doc.getElementById('sort-live');
  if (!marker) return;
  marker.dataset.col = String(col);
}

function sortTable(table, col) {
  applySortMarker(table.ownerDocument || document, col);
  var header = table.querySelector('tr');
  var ths = header.cells;
  var dir = ths[col].classList.contains('sort-asc') ? -1 : 1;
  Array.prototype.forEach.call(ths, function (th) {
    th.classList.remove('sort-asc', 'sort-desc');
  });
  ths[col].classList.add(dir === 1 ? 'sort-asc' : 'sort-desc');
  var rows = Array.prototype.filter.call(table.querySelectorAll('tr'), function (tr) {
    return tr.cells[0] && tr.cells[0].tagName === 'TD';
  });
  rows.sort(function (r1, r2) {
    return compare(cellVal(r1.cells[col] || {}), cellVal(r2.cells[col] || {}), dir);
  });
  rows.forEach(function (row) { table.appendChild(row); });
}

function bindSort() {
  document.querySelectorAll('table').forEach(function (table) {
    var header = table.querySelector('tr');
    if (!header) return;
    Array.prototype.forEach.call(header.cells, function (th, i) {
      if (th.tagName !== 'TH' || !th.textContent.trim()) return;
      th.classList.add('sortable');
      th.title = 'Нажми для сортировки';
      th.tabIndex = 0;
      th.addEventListener('click', function () { sortTable(table, i); });
      th.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          sortTable(table, i);
        }
      });
    });
  });
}

if (typeof document !== 'undefined') {
  document.addEventListener('DOMContentLoaded', bindSort);
}

if (typeof module !== 'undefined' && module.exports) {
  module.exports = { cellVal: cellVal, compare: compare, applySortMarker: applySortMarker };
}
