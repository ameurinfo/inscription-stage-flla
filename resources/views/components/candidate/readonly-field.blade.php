@props(['label', 'value'])

<div class="admin-info-item">
    <span>{{ $label }}</span>
    <strong>{{ filled($value) ? $value : 'غير متوفر' }}</strong>
</div>