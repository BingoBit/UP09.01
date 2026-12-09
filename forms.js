function checkLogin(login) {
  if (String(login || '').trim().length < 3) return 'Логин минимум 3 символа';
  return '';
}

function checkPasswords(pass, pass2) {
  if (pass !== pass2) return 'Пароли не совпадают';
  return '';
}

function checkRegister(login, pass, pass2) {
  var loginErr = checkLogin(login);
  if (loginErr) return loginErr;
  return checkPasswords(pass, pass2);
}

function emailOk(email) {
  var v = String(email || '').trim();
  if (!v) return true;
  return v.indexOf('@') > 0 && v.indexOf('.') > v.indexOf('@');
}

function rowVisible(query, lastName, groupName, groupFilter) {
  if (groupFilter && groupName !== groupFilter) return false;
  if (!String(query || '').trim()) return true;
  return lastName.toLowerCase().indexOf(String(query).trim().toLowerCase()) !== -1;
}

function gradeOk(value) {
  var v = String(value == null ? '' : value).trim();
  if (v === '') return true;
  return v === '2' || v === '3' || v === '4' || v === '5';
}

function topicOk(topic) {
  return String(topic || '').trim().length >= 3;
}

function groupNumberOk(number) {
  return String(number || '').trim() !== '';
}

function showMsg(form, text, ok) {
  var p = form.previousElementSibling;
  if (!p || !p.getAttribute || p.getAttribute('data-client-msg') !== '1') {
    p = document.createElement('p');
    p.setAttribute('data-client-msg', '1');
    form.parentNode.insertBefore(p, form);
  }
  p.className = ok ? 'ok' : 'err';
  p.textContent = text;
}

function onSubmit(e) {
  var form = e.target;

  if (form.password2 && form.last_name && form.group_id && form.login && form.first_name) {
    if (!form.last_name.value.trim() || !form.first_name.value.trim() || !form.group_id.value) {
      e.preventDefault();
      showMsg(form, 'Заполни все обязательные поля', false);
      return;
    }
    if (!emailOk(form.email.value)) {
      e.preventDefault();
      showMsg(form, 'Некорректный email', false);
      return;
    }
    var msg = checkRegister(form.login.value, form.password.value, form.password2.value);
    if (msg) {
      e.preventDefault();
      showMsg(form, msg, false);
      return;
    }
    return;
  }

  if (form.password2 && form.last_name && !form.login) {
    if (!form.last_name.value.trim() || !form.first_name.value.trim()) {
      e.preventDefault();
      showMsg(form, 'Укажи фамилию и имя', false);
      return;
    }
    if (!emailOk(form.email.value)) {
      e.preventDefault();
      showMsg(form, 'Некорректный email', false);
      return;
    }
    if (form.password.value || form.password2.value) {
      var passMsg = checkPasswords(form.password.value, form.password2.value);
      if (passMsg) {
        e.preventDefault();
        showMsg(form, passMsg, false);
        return;
      }
    }
    return;
  }

  if (form.q) {
    e.preventDefault();
    var sel = form.group_id;
    var groupFilter = sel && sel.selectedIndex > 0 ? sel.options[sel.selectedIndex].text : '';
    var table = document.querySelector('table');
    Array.prototype.forEach.call(table.querySelectorAll('tr'), function (tr) {
      if (!tr.cells[0] || tr.cells[0].tagName !== 'TD') return;
      tr.hidden = !rowVisible(form.q.value, tr.cells[0].textContent.trim(), tr.cells[3].textContent.trim(), groupFilter);
    });
    return;
  }

  if (form.querySelector('input[name^="grade"]')) {
    var bad = false;
    Array.prototype.forEach.call(form.querySelectorAll('input[name^="grade"]'), function (inp) {
      if (!gradeOk(inp.value)) bad = true;
    });
    if (bad) {
      e.preventDefault();
      showMsg(form, 'Оценка только 2, 3, 4 или 5', false);
      return;
    }
    return;
  }

  if (form.topic) {
    if (!form.group_id.value || !form.day.value) {
      e.preventDefault();
      showMsg(form, 'Укажи группу и дату', false);
      return;
    }
    if (!/^\d{4}-\d{2}-\d{2}$/.test(form.day.value)) {
      e.preventDefault();
      showMsg(form, 'Некорректная дата', false);
      return;
    }
    if (!topicOk(form.topic.value)) {
      e.preventDefault();
      showMsg(form, 'Тема короче 3 символов не сохраняется', false);
      return;
    }
    return;
  }

  var action = form.querySelector('input[name="action"]');
  if (action && action.value === 'add_group') {
    if (!groupNumberOk(form.number.value)) {
      e.preventDefault();
      showMsg(form, 'Номер группы не может быть пустым', false);
      return;
    }
    return;
  }
}

function bindForms() {
  Array.prototype.forEach.call(document.querySelectorAll('form'), function (form) {
    form.addEventListener('submit', onSubmit);
  });
}

if (typeof document !== 'undefined') {
  document.addEventListener('DOMContentLoaded', bindForms);
}

if (typeof module !== 'undefined' && module.exports) {
  module.exports = {
    checkLogin: checkLogin,
    checkPasswords: checkPasswords,
    checkRegister: checkRegister,
    emailOk: emailOk,
    rowVisible: rowVisible,
    gradeOk: gradeOk,
    topicOk: topicOk,
    groupNumberOk: groupNumberOk
  };
}