<?php
namespace Example;

class FirstType
{
    const TEXT = 'class Fake {}';
}

/** Some * text ** with class Fake {} **/
// A class name in a comment must not hide the next declaration.
interface SecondType {}
