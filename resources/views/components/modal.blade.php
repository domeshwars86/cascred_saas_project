@props(['name', 'show' => false])

<div class="modal fade" id="modal-{{ $name }}" tabindex="-1" aria-labelledby="modal-{{ $name }}-label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>

@if ($show)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            new bootstrap.Modal(document.getElementById('modal-{{ $name }}')).show();
        });
    </script>
@endif
