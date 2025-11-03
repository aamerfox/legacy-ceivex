<div class="tab-pane" id="routes_tab">
    <div class="tab-pane-header">
        <div class="form">
            <div class="input-group">
                <div class="form-group search">
                    <?php echo Form::text('search', null, ['class' => 'form-control', 'placeholder' => trans('front.search'), 'autocomplete' => 'off']); ?>

                </div>
                <?php if(Auth::User()->perm('routes', 'edit')): ?>
                    <div class="input-group-btn">
                        <a href="javascript:" class="btn btn-default" data-url="<?php echo e(route('routes.index_modal'), false); ?>" data-modal="routes_modal">
                            <i class="icon edit"></i>
                        </a>

                        <a href="javascript:" class="btn btn-primary" type="button" onClick="app.routes.create();">
                            <i class="icon add"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="tab-pane-body">
        <div id="ajax-routes"></div>
    </div>
</div>

<div class="tab-pane" id="routes_create"></div>

<div class="tab-pane" id="routes_edit"></div><?php /**PATH /var/www/Part time/saudix/Tobuli/Views/Frontend/Objects/tabs/routes.blade.php ENDPATH**/ ?>