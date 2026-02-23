{extends file='layout.tpl'}

{block name=content}
    <p><a href="/">На главную</a></p>

    <h1>{$category.name|escape}</h1>
    <p>{$category.description|default:''|escape}</p>

    <div class="controls">
        <span>Сортировка:</span>
        <a href="/category/{$category.id}?sort=date">По дате</a>
        <a href="/category/{$category.id}?sort=views">По просмотрам</a>
        <span>(текущая: {$sort|escape})</span>
    </div>

    {if $hasPosts}
        <div class="post-list">
            {foreach from=$posts item=post}
                <article class="post-card">
                    <h3><a href="/post/{$post.id}">{$post.title|escape}</a></h3>
                    <p>{$post.description|default:''|escape}</p>
                    <small>
                        Дата: {$post.created_at|escape} |
                        Просмотры: {$post.views_count|default:0|escape}
                    </small>
                </article>
            {/foreach}
        </div>

        <div class="pagination">
            {if $page > 1}
                <a href="/category/{$category.id}?sort={$sort|escape}&page={$page-1}">Предыдущая</a>
            {/if}

            <span>Страница {$page} из {$totalPages}</span>

            {if $page < $totalPages}
                <a href="/category/{$category.id}?sort={$sort|escape}&page={$page+1}">Следующая</a>
            {/if}
        </div>
    {else}
        <p>В этой категории пока нет статей.</p>
    {/if}
{/block}
