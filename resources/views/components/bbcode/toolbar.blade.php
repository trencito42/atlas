<div class="flex flex-wrap gap-2 mb-2 p-2 bg-zinc-800 border border-zinc-700 rounded-lg">
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCodeWrap('{{ $for }}', '[b]', '[/b]')"><i class="material-icons !text-base">format_bold</i></button>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCodeWrap('{{ $for }}', '[i]', '[/i]')"><i class="material-icons !text-base">format_italic</i></button>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCodeWrap('{{ $for }}', '[u]', '[/u]')"><i class="material-icons !text-base">format_underlined</i></button>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCodeWrap('{{ $for }}', '[s]', '[/s]')"><i class="material-icons !text-base">strikethrough_s</i></button>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCodeWrap('{{ $for }}', '[quote]', '[/quote]')"><i class="material-icons !text-base">format_quote</i></button>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCode('{{ $for }}', '[hr]')"><i class="material-icons !text-base">horizontal_rule</i></button>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCodeWrap('{{ $for }}', '[code]', '[/code]')"><i class="material-icons !text-base">code</i></button>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCodeWrap('{{ $for }}', '[url=]', '[/url]')"><i class="material-icons !text-base">link</i></button>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCodeWrap('{{ $for }}', '[img]', '[/img]')"><i class="material-icons !text-base">image</i></button>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCodeWrap('{{ $for }}', '[list]\n', '\n[/list]')"><i class="material-icons !text-base">list</i></button>
    <label class="inline-flex items-center">
        <input type="color" class="w-8 h-8 bg-zinc-700 border border-zinc-600 rounded cursor-pointer" onchange="insertColorBBCode('{{ $for }}', this.value); this.blur();" value="#00ff00" title="Text color">
    </label>
    <select class="px-2 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onchange="insertSizeBBCode('{{ $for }}', this.value); this.selectedIndex=0;" title="Text size">
        <option value="" selected>Size</option>
        <option value="12">12px</option>
        <option value="14">14px</option>
        <option value="16">16px</option>
        <option value="18">18px</option>
        <option value="20">20px</option>
        <option value="24">24px</option>
        <option value="28">28px</option>
        <option value="32">32px</option>
    </select>
    <button type="button" class="px-3 py-1 bg-zinc-700 hover:bg-zinc-600 text-zinc-300 rounded text-sm" onclick="insertBBCode('{{ $for }}', '[spoiler][/spoiler]')"><i class="material-icons !text-base">visibility_off</i></button>

</div>

<script>
if (!window.insertBBCodeWrap) {
    window.insertBBCodeWrap = function(textareaId, openTag, closeTag) {
        var textarea = document.getElementById(textareaId);
        if (!textarea) return;
        var start = textarea.selectionStart;
        var end = textarea.selectionEnd;
        var value = textarea.value;
        var before = value.substring(0, start);
        var selected = value.substring(start, end);
        var after = value.substring(end);
        textarea.value = before + openTag + selected + closeTag + after;
        // Place cursor after closing tag, or reselect text
        if (selected.length > 0) {
            textarea.selectionStart = before.length + openTag.length;
            textarea.selectionEnd = before.length + openTag.length + selected.length;
        } else {
            textarea.selectionStart = textarea.selectionEnd = before.length + openTag.length;
        }
        textarea.focus();
    }
}
if (!window.insertColorBBCode) {
    window.insertColorBBCode = function(textareaId, color) {
        var ta = document.getElementById(textareaId);
        if (!ta) return;
        var start = ta.selectionStart;
        var end = ta.selectionEnd;
        var value = ta.value;
        var before = value.substring(0, start);
        var selected = value.substring(start, end);
        var after = value.substring(end);
        var open = '[color=' + color + ']';
        var close = '[/color]';
        ta.value = before + open + selected + close + after;
        var caret = (before.length + open.length + selected.length);
        ta.selectionStart = ta.selectionEnd = caret;
        ta.focus();
    }
}
if (!window.insertSizeBBCode) {
    window.insertSizeBBCode = function(textareaId, size) {
        if(!size) return;
        var ta = document.getElementById(textareaId);
        if (!ta) return;
        var start = ta.selectionStart;
        var end = ta.selectionEnd;
        var value = ta.value;
        var before = value.substring(0, start);
        var selected = value.substring(start, end);
        var after = value.substring(end);
        var open = '[size=' + size + ']';
        var close = '[/size]';
        if(selected.length === 0){ selected = ''; }
        ta.value = before + open + selected + close + after;
        var caret = before.length + open.length + selected.length;
        ta.selectionStart = ta.selectionEnd = caret;
        ta.focus();
    }
}
</script>
