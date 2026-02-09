+function ($) { "use strict";
    var ItemForm = function () {
        this.initLayout()
    }

    ItemForm.prototype.initLayout = function() {
        $('#Form-secondaryTabs .tab-pane.layout-cell:not(:first-child)').addClass('padded-pane')
    }

    $(document).ready(function(){
        var form = new ItemForm()

        if ($.oc === undefined)
            $.oc = {}

        $.oc.showcaseItemForm = form
    })

}(window.jQuery);