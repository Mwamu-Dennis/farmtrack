(function(){
  function onReady(fn){
    if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',fn);
    else fn();
  }

  onReady(function(){
    var btn = document.getElementById('sidebarToggle');
    var sidebar = document.querySelector('.dashboard-sidebar');

    if(!btn || !sidebar) return;

    btn.addEventListener('click', function(){
      // Toggle a simple class that we also define in dashboard_toggle_fix.css
      sidebar.classList.toggle('sidebar-open');

      // Optional: toggle a small helper class on body for layout changes
      document.body.classList.toggle('sidebar-is-open');
    });
  });
})();

