## Delete Statements

There are three different statements in doctrine to delete. This entry
shows your possibilities and help you to decide which statement should
use.

To understand the statements we will apply them on an example. Think of
books and chapters, where book is the parent and chapter is the child
and owning entity.

![image](/images/book-chapter-er.png)

### Orphan Removal

Orphan removal delete a child entity on flush if its relation changed.
So you need to apply orphan removal on book. You will use Orphan removal
every time you use child elements that can be added and deleted. For
example in a CollectionType in Symfony forms. Orphan removal don\'t have
any effects if you just delete books. So if a book will be deleted, the
chapter entities still exists.

```php
class Book
{
    #[ORM\OneToMany(targetEntity: Chapter::class, mappedBy: 'book', orphanRemoval: true)]
    private Collection $chapters;
}

class Chapter
{
    #[ORM\ManyToOne(targetEntity: Book::class, inversedBy: 'chapters')]
    private ?Book $book = null;
}
```

A change means, that you call a setter and change the current value of the
relation.

```php
<?php

$chapter->setBook($book);      // Set it first time
$em->flush();

$chapter->setBook($book);      // Nothing changed
$chapter->setBook($otherBook); // Relation changed
$em->flush();                  // Orphan removal will be triggered
```

If you add and remove chapters over the book class, you need to update the
chapter as well, because the chapter is the owning side of the relation.

```php
<?php

class Book
{
    public function addChapter(Chapter $chapter): void
    {
        $chapter->setBook($this); // This line needs to be added
        $this->chapters->add($chapter);
    }

    public function removeChapter(Chapter $chapter): void
    {
        $chapter->setBook(null); // This line needs to be added
        $this->chapters->removeElement($chapter);
    }
}
```

### Cascade Remove

Cascade remove will call a doctrine remove on all child elements if it
was called on the parent. You apply a cascade remove on the parent
entity. Normally you use it, if the child element only exists with a
parent. So a chapter never exists alone, it will need a book.

```php
class Book
{
    #[ORM\OneToMany(targetEntity: Chapter::class, mappedBy: 'book', cascade: ['remove'])]
    private Collection $chapters;
}

class Chapter
{
    #[ORM\ManyToOne(targetEntity: Book::class, inversedBy: 'chapters')]
    private ?Book $book = null;
}
```

```php
<?php

$book->addChapter($chapter);
$em->remove($book);
$em->flush();   // chapter will also be deleted, $em->remove($chapter) will be called automatically
```

### On Delete Cascade

On delete cascade is a database feature and will remove all child elements
if the parent was deleted. So it\'s like the cascade remove from
doctrine, but you need to apply it on the child entity instead of the
parent. Because it\'s a database feature, doctrine won\'t take notice if
the child will be deleted. Normally that\'s that a problem, as long as
you don\'t work with the child after you delete the parent. Like cascade
remove, you use it if the child element only exists with a parent.

```php
class Book
{
    #[ORM\OneToMany(targetEntity: Chapter::class, mappedBy: 'book')]
    private Collection $chapters;
}

class Chapter
{
    #[ORM\ManyToOne(targetEntity: Book::class, inversedBy: 'chapters')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Book $book = null;
}
```

```php
<?php

$book->addChapter($chapter);
$em->remove($book);
$em->flush();   // chapter will also be deleted by the database. You should avoid to go on working with $chapter
```
