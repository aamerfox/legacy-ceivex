<div id="<?php echo e($lookup->getTableId(), false); ?>Container">
    <?php echo $html->table(); ?>

</div>

<?php $__env->startSection('scripts'); ?>
    <script>
        function <?php echo e("{$lookup->getTableId()}SettingsModal", false); ?>_modal_callback() {
            var $container = $('#<?php echo e($lookup->getTableId(), false); ?>Container');

            $.ajax({
                url: '<?php echo e($lookup->getRoute('table'), false); ?>',
                beforeSend: function() {
                    loader.add( $container );
                },
                success: function (response) {
                    $container.html(response);
                    initComponents($container);
                },
                complete: function() {
                    loader.remove( $container );
                }
            });
        }

        function dataTableExport(event, format) {
            event.preventDefault();

            var table = $(event.target).closest('.dataTable').DataTable();

            window.location = table.ajax.url() + "?" + $.param(table.ajax.params()) + '&action=' + format;
        }

        <?php if($lookup->isAutoRefresh()): ?>
            setInterval( function () {
                $('#<?php echo e($lookup->getTableId(), false); ?>').DataTable().ajax.reload( null, false ); // user paging is not reset on reload
            }, <?php echo e($lookup->getRefreshMiliseconds(), false); ?> );
        <?php endif; ?>
    </script>

    <?php echo $html->scripts(); ?>

<?php $__env->stopSection(); ?><?php /**PATH C:\laragon6\www\saudix\Tobuli/Views/Frontend/Lookup/partials/table.blade.php ENDPATH**/ ?>