@props(['machine'])
<x-ui.badge :variant="$machine->blocked ? 'danger' : ($machine->available ? 'success' : 'neutral')">{{ $machine->availability_label }}</x-ui.badge>
