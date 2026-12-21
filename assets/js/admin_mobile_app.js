/**
 * Central de Faturas - Admin Mobile App Shell
 * - Só atua em viewport mobile/tablet (coincide com CSS).
 * - NÃO remove funcionalidades: cria navegação inferior + "Mais" com TODOS os links do sidebar.
 * - Converte tabelas principais em "cards" (data-label) para leitura mobile.
 */
(function () {
  'use strict';
  function isMobile() { return window.matchMedia('(max-width: 991.98px)').matches; }
  function ready(fn){ if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',fn); else fn(); }

  function getSidebarLinks() {
    var links = Array.prototype.slice.call(document.querySelectorAll('.sidebar .sidebar-nav a.nav-link[href]'));
    return links.filter(function(a){
      var href = a.getAttribute('href') || '';
      if (!href || href === '#') return false;
      if (a.classList.contains('sidebar-toggle-config')) return false;
      return true;
    });
  }

  function labelFor(a){
    var t = (a.textContent || '').replace(/\s+/g,' ').trim();
    return t || 'Menu';
  }
  function iconFor(a){
    var i = a.querySelector('i');
    if (!i) return 'fa-circle';
    var classes = Array.prototype.slice.call(i.classList);
    var ico = classes.find(function(c){ return c.indexOf('fa-') === 0 && c !== 'fa-fw'; });
    return ico || 'fa-circle';
  }
  function hrefFile(href){
    try { return (new URL(href, window.location.origin)).pathname.split('/').pop(); } catch(e){ return href; }
  }
  function currentFile(){ return window.location.pathname.split('/').pop(); }

  function isActiveLink(a){
    if (a.classList.contains('active')) return true;
    return hrefFile(a.getAttribute('href')) === currentFile();
  }

  function buildBottomNav(links) {
    if (document.querySelector('.admin-bottom-nav')) return;
    // Escolhe principais (prioridade)
    var priority = ['index.php','cadastro.php','emissao.php','recibos.php','inadimplencia.php'];
    var byFile = {};
    links.forEach(function(a){ byFile[hrefFile(a.getAttribute('href'))] = a; });

    var primary = [];
    priority.forEach(function(f){ if (byFile[f]) primary.push(byFile[f]); });
    // completa com os primeiros se faltar
    for (var i=0;i<links.length && primary.length<4;i++) {
      if (primary.indexOf(links[i]) === -1) primary.push(links[i]);
    }
    primary = primary.slice(0,4);

    var nav = document.createElement('nav');
    nav.className = 'admin-bottom-nav';
    nav.setAttribute('aria-label', 'Navegação principal');

    primary.forEach(function(a){
      var item = document.createElement('a');
      item.href = a.getAttribute('href');
      item.className = isActiveLink(a) ? 'active' : '';
      item.innerHTML = '<i class="fas ' + iconFor(a) + '"></i><span class="nav-label"></span>';
      item.querySelector('.nav-label').textContent = labelFor(a);
      nav.appendChild(item);
    });

    var moreBtn = document.createElement('button');
    moreBtn.type = 'button';
    moreBtn.className = 'admin-more-btn';
    moreBtn.innerHTML = '<i class="fas fa-bars"></i><span class="nav-label">Mais</span>';
    moreBtn.addEventListener('click', function(){ openMore(true); });
    nav.appendChild(moreBtn);

    document.body.appendChild(nav);
    buildMoreSheet(links);
  }

  function buildMoreSheet(links) {
    if (document.querySelector('.admin-more-sheet')) return;
    var sheet = document.createElement('div');
    sheet.className = 'admin-more-sheet';
    sheet.innerHTML = '<div class="admin-more-backdrop"></div><div class="admin-more-panel" role="dialog" aria-modal="true" aria-label="Menu"><div class="admin-more-handle"></div><div class="admin-more-title">Menu</div><div class="admin-more-content"></div></div>';
    document.body.appendChild(sheet);
    sheet.querySelector('.admin-more-backdrop').addEventListener('click', function(){ openMore(false); });

    var content = sheet.querySelector('.admin-more-content');
    // Agrupa por seções do sidebar
    var nav = document.querySelector('.sidebar .sidebar-nav');
    if (!nav) { renderFlat(content, links); return; }

    var children = Array.prototype.slice.call(nav.children);
    var currentSection = 'Menu';
    var section = makeSection(content, currentSection);
    children.forEach(function(el){
      if (el.classList && el.classList.contains('nav-section')) {
        currentSection = (el.textContent||'').trim() || 'Menu';
        section = makeSection(content, currentSection);
        return;
      }
      if (el.tagName === 'A' && el.classList.contains('nav-link') && !el.classList.contains('sidebar-toggle-config')) {
        appendLink(section.grid, el);
      }
      if (el.tagName === 'DIV' && el.id === 'configSubmenu') {
        // garante seção Configurações
        var secCfg = ensureSection(content, 'Configurações');
        Array.prototype.slice.call(el.querySelectorAll('a.nav-link[href]')).forEach(function(a){ appendLink(secCfg.grid, a); });
      }
      // divs de aviso (sem nav-link) são ignoradas
    });

    // Se por algum motivo ficou vazio, fallback
    if (!content.querySelector('a')) renderFlat(content, links);
  }

  function makeSection(content, title){
    var wrap = document.createElement('div');
    wrap.className = 'admin-more-group';
    wrap.innerHTML = '<div class="admin-more-section"></div><div class="admin-more-grid"></div>';
    wrap.querySelector('.admin-more-section').textContent = title;
    content.appendChild(wrap);
    return {wrap: wrap, grid: wrap.querySelector('.admin-more-grid')};
  }
  function ensureSection(content, title){
    var secs = Array.prototype.slice.call(content.querySelectorAll('.admin-more-group'));
    for (var i=0;i<secs.length;i++){
      var s = secs[i].querySelector('.admin-more-section');
      if (s && s.textContent.trim().toLowerCase() === title.toLowerCase()) return {wrap: secs[i], grid: secs[i].querySelector('.admin-more-grid')};
    }
    return makeSection(content, title);
  }
  function appendLink(grid, a){
    var href = a.getAttribute('href');
    if (!href || href === '#') return;
    // evita duplicados
    var safeHref = (window.CSS && CSS.escape) ? CSS.escape(href) : href.replace(/[^a-zA-Z0-9_\-/:.]/g, '\\$&');
    try { if (grid.querySelector('a[href="'+safeHref+'"]')) return; } catch(e) {}
    var item = document.createElement('a');
    item.href = href;
    var txt = labelFor(a);
    var danger = /logout\.php/i.test(href) || /sair/i.test(txt);
    if (danger) item.className = 'danger';
    item.innerHTML = '<i class="fas ' + iconFor(a) + '"></i><span></span>';
    item.querySelector('span').textContent = txt;
    grid.appendChild(item);
  }
  function renderFlat(content, links){
    var sec = makeSection(content, 'Menu');
    links.forEach(function(a){ appendLink(sec.grid, a); });
  }

  function openMore(open){
    var sheet = document.querySelector('.admin-more-sheet');
    var btn = document.querySelector('.admin-more-btn');
    if (!sheet) return;
    sheet.classList.toggle('open', !!open);
    if (btn) btn.classList.toggle('active', !!open);
    document.body.style.overflow = open ? 'hidden' : '';
  }

  // Fecha o sheet ao navegar
  document.addEventListener('click', function(e){
    var a = e.target.closest('.admin-more-sheet a');
    if (a) openMore(false);
  });

  function enhanceTables(){
    var tables = Array.prototype.slice.call(document.querySelectorAll('.main-content table.table, .main-content table'));
    tables.forEach(function(table){
      if (table.classList.contains('no-mobile-cards')) return;
      if (table.closest('.no-mobile-cards')) return;
      if (table.classList.contains('mobile-card-table')) { applyLabels(table); return; }
      // evita tabelas muito pequenas/complexas (muitos colspans) - ainda assim tentamos
      var headers = Array.prototype.slice.call(table.querySelectorAll('thead th')).map(function(th){
        return (th.textContent||'').replace(/\s+/g,' ').trim() || 'Campo';
      });
      if (!headers.length) return;
      // marca
      table.classList.add('mobile-card-table');
      table.dataset.mobileHeaders = JSON.stringify(headers);
      applyLabels(table);
      // envolve em responsivo se não estiver
      if (!table.closest('.table-responsive')) {
        var wrap = document.createElement('div');
        wrap.className = 'table-responsive';
        table.parentNode.insertBefore(wrap, table);
        wrap.appendChild(table);
      }
    });
  }

  function applyLabels(table){
    var headers = [];
    try { headers = JSON.parse(table.dataset.mobileHeaders || '[]'); } catch(e) { headers = []; }
    if (!headers.length) {
      headers = Array.prototype.slice.call(table.querySelectorAll('thead th')).map(function(th){ return (th.textContent||'').replace(/\s+/g,' ').trim() || 'Campo'; });
      table.dataset.mobileHeaders = JSON.stringify(headers);
    }
    Array.prototype.slice.call(table.querySelectorAll('tbody tr')).forEach(function(tr){
      var tds = Array.prototype.slice.call(tr.children).filter(function(c){ return c.tagName === 'TD' || c.tagName === 'TH'; });
      tds.forEach(function(td, idx){
        if (!td.getAttribute('data-label')) {
          var label = headers[idx] || 'Campo';
          td.setAttribute('data-label', label);
          var l = label.toLowerCase();
          if (l.indexOf('aç') !== -1 || l.indexOf('acao') !== -1 || td.querySelector('.btn')) td.classList.add('actions-cell');
        }
      });
    });
  }

  function markNoCardTables(){
    // Tabelas de layout específicas podem ser opt-out se necessário
    ['.table-borderless'].forEach(function(sel){
      document.querySelectorAll(sel).forEach(function(t){ t.classList.add('no-mobile-cards'); });
    });
  }

  function init(){
    if (!isMobile()) return;
    if (!document.querySelector('.main-content')) return;
    var links = getSidebarLinks();
    if (links.length) buildBottomNav(links);
    markNoCardTables();
    enhanceTables();
    // re-aplica em mudanças dinâmicas simples
    var mo = new MutationObserver(function(){ if(isMobile()) enhanceTables(); });
    mo.observe(document.body, {childList:true, subtree:true});
  }

  ready(init);
  window.addEventListener('resize', function(){
    // se entrou no mobile depois, inicializa
    if (isMobile() && !document.querySelector('.admin-bottom-nav')) init();
    if (!isMobile()) {
      var sheet = document.querySelector('.admin-more-sheet');
      if (sheet) sheet.classList.remove('open');
      document.body.style.overflow = '';
    }
  });
})();
