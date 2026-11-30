<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar · {{ $student->name }}</h2>
    </x-slot>
    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <form method="POST" action="{{ route('students.update', $student) }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                @csrf
                @method('PUT')
                @include('students._form')
                <div class="flex items-center gap-3">
                    <x-primary-button>Salvar</x-primary-button>
                    <a href="{{ route('students.show', $student) }}" class="text-sm text-gray-600 hover:underline">Cancelar</a>
                </div>
            </form>
            @if (auth()->user()->isAdmin())
                <form method="POST" action="{{ route('students.destroy', $student) }}" onsubmit="return confirm('Remover este aluno? O histórico de presença é mantido.')" class="text-right">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm text-red-600 hover:underline">Remover aluno</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
