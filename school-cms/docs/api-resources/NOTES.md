# General

## Multilingual
- Let's remove the enforced dv locale on the items.
- Just validate all required fields are present for the locales being set in the request. (If there is a dv,ar,en title, all other required fields should be available in dv,ar,en too.)

## Featured
- For all resources, we should only return latest 5 featured items

## Tags
- Add tags to News, Downloads, Gallery, ActivityPosts, Events, Announcements
- Would help with filtering and searching
- Can also be used to set seo items
- So probably a HasTags trait
- We can just store it as a json string, no point in complicating it

## Keywords / Meta
- We should add these keywords to all news: `arabiyya, arabiyyaschool, almadhrasathularabiyyathulislamiyya, {posttype (news,scout,download,etc)}, {title}`
- Probably Seed all the generic keywords
- We should generate the meta fields: title, description, author, etc. - We do have the information.

## Lexical RTF
- I believe it is best to serialize to JSON and store that

---
# Notes on Resources

## Settings
- Since this is going to be used to generate the UI, we should mandate all three languages

## Pages:
- Probably need to be able to associate with a particular Activity so we can create a page that gives an overview of the activity, etc. 

## Activities:
- Can activities have pages associated with it? (Ideally it should have pages associated with it.)
- I don't think this needs to have media field
- The core Activities table will be used to build the menu 
```
Activities (Menu Structure)
  ├── Uniform Bodies 
  |     ├── Scout
  |     |     ├── Scout Overview Page // optional
  |     |     └── Posts (Activity-specific content)
  |     └── Girl Guide
  |           ├── Girl Guide Overview Page  // optional
  |           └── Posts (Activity-specific content)
  └── Clubs
        ├── Science Club
              ├── Science Club Overview Page  // optional
        |     └── Posts (Activity-specific content)
        └── Math Club
              ├── Math Club Overview Page  // optional
              └── Posts (Activity-specific content)
```
- ActivityPosts under each activity, should not enforce a particular language as mandatory. 

## Activity Posts
- Make short description mandatory for languages provided

## News:
- For short descriptions, we should require them for the languages titles and contents are set for.
- We don't need to require Dhivehi to be a must language. Should be allowed to create in any language.
- We need to require a cover image for each article or set a generic one.
- Is there an api in place to update View and Share count?

## Gallery
- Make description mandatory


## Need to add
### Countdown
- Title
- End date & time
- Active

For stuff like upcoming exams, etc.
Or can we use a currently available resource for this?


