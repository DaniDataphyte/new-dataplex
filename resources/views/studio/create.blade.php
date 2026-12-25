@extends('layout')
@section('title','Create dataset')
@section('body')
<div class="dataset-setup">
    <a class="back" href="/studio">← Publishing studio</a>
    <h1>Create a dataset</h1>
    <div class="setup-grid">
        <form class="setup-form" method="post" action="/studio/datasets">
            @csrf
            <fieldset><legend>Dataset details</legend>
                <label>Dataset title<input required maxlength="150" name="name" value="{{old('name')}}" placeholder="e.g. State health expenditure"></label>
                <label>Source<input required maxlength="1000" name="source" value="{{old('source')}}" placeholder="Institution, report or publication"></label>
                <div class="fields">
                    <label>Coverage<input required maxlength="500" name="coverage" value="{{old('coverage')}}" placeholder="Places and years covered"></label>
                    <label>Unit<input required maxlength="80" name="unit" value="{{old('unit')}}" placeholder="e.g. Naira per resident"></label>
                </div>
            </fieldset>
            <fieldset><legend>Display rights</legend>
                <label class="rights-choice"><input type="radio" name="access" value="internal" @checked(old('access','internal')==='internal')><span>Internal only<small>Keep this dataset within the staff workspace.</small></span></label>
                <label class="rights-choice"><input type="radio" name="access" value="public" @checked(old('access')==='public')><span>Cleared for public charts<small>Staff can publish visualisations from this dataset.</small></span></label>
            </fieldset>
            <div class="setup-actions"><a href="/studio">Cancel</a><button>Create dataset</button></div>
        </form>
        <aside class="setup-guide"><h2>Publishing workflow</h2><ol>
            <li><strong>Describe the dataset</strong><span>Record its source, coverage, unit and display rights.</span></li>
            <li><strong>Upload your CSV</strong><span>Review the rows and select the series, period and value columns.</span></li>
            <li><strong>Publish a release</strong><span>Use a public dataset release to create a chart and share its embed.</span></li>
        </ol></aside>
    </div>
</div>
@endsection
