<?php $unique_list = 'listfields-' . time(); ?>

<div class="row">
    <div class="col-sm-12">
        <div class="form-group">
            <label for="add-column"><?php echo e(trans('front.add_column'), false); ?></label>
            <select class="form-control" onchange="addListField(this, '<?php echo e($unique_list, false); ?>');" id="add-column">
                <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($key, false); ?>"><?php echo e($field['title'], false); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
    </div>
</div>

<hr>

<div class="panel-group" id="<?php echo e($unique_list, false); ?>" role="tablist" aria-multiselectable="true">
    <?php $i = 0; $j = 0; ?>
    <?php $__currentLoopData = $settings['columns']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $column): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="panel panel-default">
        <div class="panel-heading" role="tab" id="listfield<?php echo e($i, false); ?>">
            <div class="pull-right">
                <?php if(!empty($column['type']) && in_array($column['type'], $numeric_sensors)): ?>
                <a role="button" data-toggle="collapse" href="#fieldsettings<?php echo e($i, false); ?>" aria-expanded="false" >
                    <i class="fa fa-cog fa-lg" aria-hidden="true"></i>
                </a>
                <?php endif; ?>
                <a role="button" href="javascript:" onClick="removeListField(this, '.panel');">
                    <i class="fa fa-times fa-lg" aria-hidden="true"></i>
                </a>
            </div>
            <h4 class="panel-title"><?php echo e($column['title'], false); ?></h4>
        </div>
        <div id="fieldsettings<?php echo e($i, false); ?>" class="panel-collapse collapse" role="tabpanel" aria-labelledby="listfield<?php echo e($i, false); ?>">
            <div class="panel-body">
                <?php echo Form::hidden('columns['.$i.'][field]', $column['field']); ?>

                <?php echo Form::hidden('columns['.$i.'][class]', $column['class']); ?>


                <?php if(!empty($column['type'])): ?>
                <?php echo Form::hidden('columns['.$i.'][type]', $column['type']); ?>

                <?php endif; ?>

                <table class="table">
                    <tr>
                        <th><?php echo e(trans('front.from'), false); ?></th>
                        <th><?php echo e(trans('front.to'), false); ?></th>
                        <th><?php echo e(trans('validation.attributes.color'), false); ?></th>
                        <th>
                            <a role="button" href="javascript:" onClick="addListColorField(this, <?php echo e($i, false); ?>);">
                                <i class="fa fa-plus-square" aria-hidden="true"></i> <?php echo e(trans('global.add'), false); ?>

                            </a>
                        </th>
                    </tr>
                    <?php if (! (empty($column['color']))): ?>
                        <?php $__currentLoopData = $column['color']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $j => $color): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php echo Form::text('columns['.$i.'][color]['.$j.'][from]', $color['from'], ['class' => 'form-control']); ?></td>
                            <td><?php echo Form::text('columns['.$i.'][color]['.$j.'][to]', $color['to'], ['class' => 'form-control']); ?></td>
                            <td><?php echo Form::text('columns['.$i.'][color]['.$j.'][color]', $color['color'], ['class' => 'form-control colorpicker']); ?></td>
                            <td>
                                <a role="button" href="javascript:" onClick="removeListField(this, 'tr');">
                                    <i class="fa fa-times fa-lg" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                        <?php $j++; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
    <?php $i++; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<script>
  var i_listview  = <?php echo e($i, false); ?>;
  var j_listview = <?php echo e($j, false); ?>;
  var numeric_sensors = <?php echo json_encode($numeric_sensors); ?>;
  var fields = <?php echo json_encode($fields); ?>;

  $( function() {
    $( "#<?php echo e($unique_list, false); ?>" ).collapse().sortable({
        handle: '.panel-heading'
    });
    $('.colorpicker').colorpicker();
  } );
</script><?php /**PATH C:\laragon6\www\saudix\Tobuli\Views/Frontend/ObjectsList/form.blade.php ENDPATH**/ ?>