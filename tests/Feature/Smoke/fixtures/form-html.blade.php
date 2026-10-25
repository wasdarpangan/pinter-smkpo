{{ html()->modelForm($model, 'POST', url('master/course/update'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
{{ html()->text('title', null)->attributes(['class' => 'prompt srch_explore', 'placeholder' => 'Judul']) }}
{{ html()->select('type', ['One' => '1 Materi', 'Many' => '> 1 Materi'], null)->attributes(['class' => 'prompt', 'id' => 'input-type'])->placeholder('Choose ..') }}
{{ html()->textarea('description', null)->attributes(['rows' => '3']) }}
{{ html()->number('order', null)->attributes(['required']) }}
{{ html()->password('password')->attributes(['id' => 'myPassword']) }}
{{ html()->closeModelForm() }}
