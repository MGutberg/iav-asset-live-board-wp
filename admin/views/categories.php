<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap ialb-wrap">
    <h1>Kategorien verwalten</h1>

    <div class="ialb-card">
        <div class="ialb-row-between">
            <h2>Kategorien</h2>
            <button type="button" class="button button-primary" id="cat-new">Neue Kategorie</button>
        </div>
        <div id="cat-form" style="display:none;"></div>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th>Name</th><th>Icon</th><th>Beschreibung</th><th></th></tr></thead>
            <tbody id="cat-tbody"></tbody>
        </table>
    </div>
</div>

<script>
jQuery(function($){
    var cats = [];
    function ajax(action, data, cb) { $.post(IALB.ajax_url, $.extend({action:'ialb_'+action, nonce:IALB.nonce}, data||{}), cb); }

    function load() { ajax('categories_list', {}, function(c){ cats=c; render(); }); }
    load();

    function render() {
        var tbody = $('#cat-tbody').empty();
        cats.forEach(function(c){
            tbody.append('<tr><td><b>'+c.name+'</b></td><td>'+c.icon+'</td><td>'+(c.description||'')+'</td><td><button type="button" class="button-link" data-edit="'+c.id+'">Bearbeiten</button> | <button type="button" class="button-link" data-del="'+c.id+'">Löschen</button></td></tr>');
        });
    }

    function form(c) {
        c = c || {name:'', icon:'monitor', description:''};
        var icons = ['monitor','printer','laptop','server','router','phone','keyboard','mouse','headphones','cable'];
        var iconOpts = icons.map(function(i){ return '<option value="'+i+'"'+(i===c.icon?' selected':'')+'>'+i+'</option>'; }).join('');
        $('#cat-form').html(
            '<h3>'+(c.id?'Bearbeiten':'Neu')+'</h3>'+
            '<div class="ialb-form-grid">'+
                '<label>Name *<input type="text" id="cf-name" value="'+(c.name||'')+'"></label>'+
                '<label>Icon<select id="cf-icon">'+iconOpts+'</select></label>'+
                '<label class="ialb-full">Beschreibung<input type="text" id="cf-desc" value="'+(c.description||'')+'"></label>'+
            '</div>'+
            '<p><button type="button" class="button button-primary" id="cf-save">Speichern</button> <button type="button" class="button" id="cf-cancel">Abbrechen</button></p>'
        ).show();
        $('#cf-name').data('id', c.id||0);
    }

    $('#cat-new').on('click', function(){ form(); });
    $(document).on('click', '[data-edit]', function(){
        var id = $(this).data('edit'); form(cats.find(function(c){return c.id==id;}));
    });
    $(document).on('click', '[data-del]', function(){
        if (!confirm('Kategorie löschen?')) return;
        ajax('categories_delete', {id:$(this).data('del')}, load);
    });
    $(document).on('click', '#cf-save', function(){
        var data = {id:$('#cf-name').data('id'), name:$('#cf-name').val(), icon:$('#cf-icon').val(), description:$('#cf-desc').val()};
        if (!data.name) return alert('Name erforderlich.');
        ajax('categories_save', data, function(){ $('#cat-form').hide(); load(); });
    });
    $(document).on('click', '#cf-cancel', function(){ $('#cat-form').hide(); });
});
</script>
