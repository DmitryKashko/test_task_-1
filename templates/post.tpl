{extends file='layout.tpl'}

{block name=content}
    <p><a href="/">На главную</a></p>

    <article>
        <h1>{$post.title|escape}</h1>
        {if $post.image}
            <img class="post-image" src="{$post.image|escape}" alt="{$post.title|escape}">
        {/if}

        <p>{$post.description|default:''|escape}</p>
        <p><small>Просмотры: {$post.views_count|default:0|escape}</small></p>

        <h3>Категории</h3>
        {if $post.categories|@count > 0}
            <ul>
                {foreach from=$post.categories item=category}
                    <li><a href="/category/{$category.id}">{$category.name|escape}</a></li>
                {/foreach}
            </ul>
        {else}
            <p>Категории не указаны.</p>
        {/if}

        <h3>Текст статьи</h3>
        <div>{$post.content|escape|nl2br}</div>
    </article>

    <section class="section">
        <h2>Похожие статьи</h2>
        {if $similarPosts|@count > 0}
            <div class="post-list">
                {foreach from=$similarPosts item=similar}
                    <article class="post-card">
                        <h3><a href="/post/{$similar.id}">{$similar.title|escape}</a></h3>
                        <p>{$similar.description|default:''|escape}</p>
                    </article>
                {/foreach}
            </div>
        {else}
            <p>Похожие статьи не найдены.</p>
        {/if}
    </section>
{/block}
