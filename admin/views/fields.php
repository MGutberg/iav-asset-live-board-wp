<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="wrap ialb-wrap">
    <h1>Benutzerdefinierte Felder</h1>

    <div class="ialb-card">
        <div class="ialb-row-between">
            <div>
                <label>Kategorie-Filter: <select id="fld-filter"><option value="">Alle</option></select></label>
            </div>
            <button type="button" class="button button-primary" id="fld-new">Neues Feld</button>
        </div>
        <div id="fld-form" style="display:none;"></div>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th>Kategorie</th><th>Feldname</th><th>Typ</th><th>Pflicht</th><th></th></tr></thead>
            <tbody id="fld-tbody"></tbody>
        </table>
    </div>
</div>

<script>
jQuery(function($){
    var cats=[], fields=[];
    function ajax(a, d, cb) { $.post(IALB.ajax_url, $.extend({action:'ialb_'+a, nonce:IALB.nonce}, d||{}), cb); }

    function load() {
        ajax('categories_list', {}, function(c){
            cats = c;
            var sel = $('#fld-filter').empty().append('<option value="">Alle</option>');
            cats.forEach(function(cc){ sel.append('<option value="'+cc.id+'">'+cc.name+'</option>'); });
            loadFields();
        });
    }
    function loadFields() {
        var cid = $('#fld-filter').val();
        ajax('fields_list', {category_id:cid||0}, function(f){ fields=f; render(); });
    }
    $('#fld-filter').on('change', loadFields);
    load();

    function catName(id) { var c=cats.find(function(cc){return cc.id==id;}); return c?c.name:''; }

    function render() {
        var tbody = $('#fld-tbody').empty();
        fields.forEach(function(f){
            tbody.append('<tr><td>'+catName(f.category_id)+'</td><td><b>'+f.name+'</b></td><td>'+f.field_type+'</td><td>'+(f.required==1?'Ja':'Nein')+'</td><td><button type="button" class="button-link" data-edit="'+f.id+'">Bearbeiten</button> | <button type="button" class="button-link" data-del="'+f.id+'">Löschen</button></td></tr>');
        });
    }

    function form(f) {
        f = f || {category_id:'', name:'', field_type:'text', required:0, options_parsed:null};
        var catOpts = '<option value="">Bitte wählen</option>' + cats.map(function(c){return '<option value="'+c.id+'"'+(c.id==f.category_id?' selected':'')+'>'+c.name+'</option>';}).join('');
        var types = [['text','Text'],['number','Zahl'],['date','Datum'],['select','Auswahl']];
        var typeOpts = types.map(function(t){return '<option value="'+t[0]+'"'+(t[0]===f.field_type?' selected':'')+'>'+t[1]+'</option>';}).join('');
        var optsText = (f.options_parsed && f.options_parsed.choices) ? f.options_parsed.choices.join(', ') : '';
        $('#fld-form').html(
            '<h3>'+(f.id?'Bearbeiten':'Neu')+'</h3>'+
            '<div class="ialb-form-grid">'+
                '<label>Kategorie *<select id="ff-cat">'+catOpts+'</select></label>'+
                '<label>Feldname *<input type="text" id="ff-name" value="'+(f.name||'')+'"></label>'+
                '<label>Typ<select id="ff-type">'+typeOpts+'</select></label>'+
                '<label><input type="checkbox" id="ff-required"'+(f.required==1?' checked':'')+'> Pflichtfeld</label>'+
                '<label class="ialb-full" id="ff-opts-wrap" style="display:'+(f.field_type==='select'?'block':'none')+'">Optionen (kommagetrennt)<input type="text" id="ff-opts" value="'+optsText+'" placeholder="Option 1, Option 2, ..."></label>'+
            '</div>'+
            '<p><button type="button" class="button button-primary" id="ff-save">Speichern</button> <button type="button" class="button" id="ff-cancel">Abbrechen</button></p>'
        ).show();
        $('#ff-name').data('id', f.id||0);
        $('#ff-type').on('change', function(){ $('#ff-opts-wrap').toggle(this.value==='select'); });
    }

    $('#fld-new').on('click', function(){ form(); });
    $(document).on('click', '[data-edit]', function(){ var id=$(this).data('edit'); form(fields.find(function(x){return x.id==id;})); });
    $(document).on('click', '[data-del]', function(){
        if (!confirm('Feld löschen?')) return;
        ajax('fields_delete', {id:$(this).data('del')}, loadFields);
    });
    $(document).on('click', '#ff-save', function(){
        var data = {
            id:$('#ff-name').data('id'),
            category_id:$('#ff-cat').val(),
            name:$('#ff-name').val(),
            field_type:$('#ff-type').val(),
            required:$('#ff-required').is(':checked')?1:0,
            options_text:$('#ff-opts').val()
        };
        if (!data.name || !data.category_id) return alert('Kategorie und Name erforderlich.');
        ajax('fields_save', data, function(){ $('#fld-form').hide(); loadFields(); });
    });
    $(document).on('click', '#ff-cancel', function(){ $('#fld-form').hide(); });
});
</script>
