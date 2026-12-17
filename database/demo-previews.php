<?php

return [
    'Java from the Ground Up' => <<<'LESSON'
Mini-lesson: Trace a for loop

Goal
Follow how initialization, the condition, and the update control a Java loop.

Worked example
int total = 0;
for (int n = 1; n <= 4; n++) {
    total += n;
    System.out.println(total);
}

On each pass, Java checks n <= 4 before running the body. When n is 1, 2, 3, and 4, the running total becomes 1, 3, 6, and 10. After n increments to 5, the condition is false and the loop ends.

Try it
Set the total to zero again. Change the loop to start at 2, stop at 6, and add 2 to n each time. Write down each value printed before running it.

Check your work
The loop visits 2, 4, and 6. The output is 2, then 6, then 12.
LESSON,
    'Calculus Exam Practice' => <<<'LESSON'
Mini-lesson: Use the power rule to find a slope

Goal
Differentiate each term of a polynomial and evaluate the slope at a point.

Worked example
For f(x) = 3x^2 + 2x, multiply the first coefficient by 2 and reduce its exponent by 1. The derivative is f'(x) = 6x + 2. At x = 2, the tangent slope is 14.

Try it
Find g'(x) for g(x) = 2x^3 - 5x + 4. Then calculate g'(1). What does the positive or negative sign of the result tell you about the curve at x = 1?

Check your work
g'(x) = 6x^2 - 5, so g'(1) = 1. A positive derivative means the curve is rising at that point. The constant term contributes zero to the derivative.
LESSON,
    'Designing Your First Interface' => <<<'LESSON'
Mini-lesson: Make the main action easy to find

Goal
Use labels, placement, and visual emphasis to help a visitor choose an action.

Worked example
On a course details page, a visitor should be able to scan the course title and price, then find "Add to cart." Give that button a filled background. Place an "Open preview" text link by the preview material so visitors can sample it without competing with the purchase button.

Try it
Sketch a mobile version of a course page with a title, price, preview, and checkout button. Ask someone to point to the first action they would take, then revise the design based on their answer.

Check your work
The price and purchase button should be easy to find together. The preview link should still look clickable. Check that a keyboard user can reach both actions and see which one is focused.
LESSON,
    'Chemistry Study Notes' => <<<'LESSON'
Mini-lesson: Balance a chemical equation

Goal
Balance an equation by changing coefficients and use it to find a mole ratio.

Worked example
Start with H2 + O2 -> H2O. Place a 2 before H2O to balance the two oxygen atoms. There are now four hydrogen atoms on the right, so place a 2 before H2 on the left.

2 H2 + O2 -> 2 H2O

Both sides now have four hydrogen atoms and two oxygen atoms. The coefficients show that 2 moles of H2 react with 1 mole of O2.

Try it
Balance N2 + H2 -> NH3. Then find how many moles of H2 are needed to react with 2 moles of N2.

Check your work
N2 + 3 H2 -> 2 NH3. The ratio is 3 moles of H2 per mole of N2, so 2 moles of N2 need 6 moles of H2.
LESSON,
    'A Better Exam Revision Plan' => <<<'LESSON'
Mini-lesson: Turn revision into a feedback loop

Goal
Use recall and correction to identify what still needs work.

Worked example
For a 20-minute session, spend 5 minutes writing what you can remember without notes, 10 minutes answering two practice questions, and 5 minutes checking and correcting your answers. Put one question you missed on your next review list.

Try it
Pick a topic you studied this week. Write three short prompts, close your notes, and answer each one. Review your answers and schedule another recall session for tomorrow.

Check your work
For each missed answer, write the correct answer and note whether you forgot a fact or applied the wrong method. Start tomorrow's session with the prompt that exposed the biggest gap.
LESSON,
    'Python Data Structures' => <<<'LESSON'
Mini-lesson: Choose a list, set, or dictionary

Goal
Pick a data structure based on what you need to keep or look up.

Worked example
names = ["Ali", "Maya", "Ali"]
print(len(names))          # 3 entries, including the duplicate
print(len(set(names)))     # 2 distinct names

A list preserves order and duplicates. A set keeps distinct items. A dictionary can store a count for each name, such as {"Ali": 2, "Maya": 1}.

Try it
For tags = ["java", "sql", "java", "css", "sql"], find the total number of entries and the number of distinct tags. Then make a dictionary of tag counts.

Check your work
There are five total entries and three distinct tags. The counts are java: 2, sql: 2, and css: 1.
LESSON,
    'SQL Queries for Beginners' => <<<'LESSON'
Mini-lesson: Filter and sort catalog rows

Goal
Use WHERE to choose rows and ORDER BY to control their order.

Worked example
SELECT title, price
FROM courses
WHERE price < 10.00
ORDER BY price ASC, title ASC;

The query leaves out courses priced exactly 10.00. It sorts by price first, then alphabetically by title when prices tie.

Try it
Write a query that lists the titles and prices of published courses priced at 10.00 or less. Put the most expensive matching courses first and break ties alphabetically.

Check your work
Use WHERE is_published = TRUE AND price <= 10.00. Then use ORDER BY price DESC, title ASC. Add AND archived_at IS NULL if you only want listings currently visible in the catalog.
LESSON,
    'Responsive Layouts with CSS Grid' => <<<'LESSON'
Mini-lesson: Build a responsive card grid

Goal
Make one layout adapt to a narrow phone and a wide desktop.

Worked example
.course-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 14rem), 1fr));
    gap: 1rem;
}

The grid fits as many columns as it can. The min(100%, 14rem) expression lets a card shrink to the container width when the container is narrower than 14rem.

Try it
Place six cards in the grid. Test at 320px and 1024px. At the wide size, also test a card with a long title and check whether its content wraps.

Check your work
The grid should fit into one column on a narrow screen, then add columns as space allows without causing horizontal scrolling. A long, unbroken title may also need overflow-wrap: anywhere on its text element.
LESSON,
    'Git and GitHub Team Practice' => <<<'LESSON'
Mini-lesson: Review a small change before committing

Goal
Create a feature branch and make a commit that a teammate can review easily.

Worked example
git switch -c feature/course-copy
git status --short
git diff
git add README.md
git diff --cached
git commit -m "Clarify course preview setup"

The first diff shows unstaged edits. The cached diff shows exactly what will go into the commit.

Try it
Change one instruction in README.md and one label in a project file. Stage only the README change and make a descriptive commit for it. Then check the working tree.

Check your work
git show --stat HEAD should list only README.md. The label edit should still appear as an unstaged change in git status --short.
LESSON,
    'Python Functions and Variables' => <<<'LESSON'
Mini-lesson: Return a value from a function

Goal
Pass values as arguments and reuse a function's result.

Worked example
def total(unit_price, quantity):
    return unit_price * quantity

subtotal = total(2.50, 4)
print(subtotal)  # 10.0

The function takes two arguments and returns the subtotal. Keeping print outside the function lets other code test or format the result.

Try it
Write a function named remaining_budget that takes a budget, a unit price, and a quantity. Use total to calculate the cost and return the money left. Try a budget of 20 with 3 items costing 4 each, then try a quantity of zero.

Check your work
The first call returns 8. The second returns 20 because the total cost is zero.
LESSON,
];
